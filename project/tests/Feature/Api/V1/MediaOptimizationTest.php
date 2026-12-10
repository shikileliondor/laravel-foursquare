<?php

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

it('shrinks large uploads and serves a webp thumbnail', function () {
    Storage::fake('public');
    Sanctum::actingAs(User::factory()->create(['role' => 'SUPER_ADMIN', 'status' => 'ACTIVE']));

    $response = $this->post('/api/v1/admin/media', ['file' => UploadedFile::fake()->image('photo.jpg', 3200, 2400)], ['Accept' => 'application/json'])
        ->assertCreated();

    $media = Media::findOrFail($response->json('data.id'));
    expect([$media->width, $media->height])->toBe([1600, 1200])
        ->and($media->thumb_path)->toBe('media/thumbs/'.pathinfo($media->path, PATHINFO_FILENAME).'.webp')
        ->and(Storage::disk('public')->exists($media->thumb_path))->toBeTrue()
        ->and($response->json('data.thumb_url'))->toContain('variant=thumb');

    $this->get("/api/v1/media/{$media->id}/file?variant=thumb")->assertOk()->assertHeader('content-type', 'image/webp');

    $this->deleteJson("/api/v1/admin/media/{$media->id}")->assertOk();
    expect(Storage::disk('public')->exists($media->thumb_path))->toBeFalse();
});

it('optimizes existing images once and falls back to the original url', function () {
    Storage::fake('public');
    Storage::disk('public')->put('media/old.jpg', UploadedFile::fake()->image('old.jpg', 2000, 1000)->getContent());
    $media = Media::create(['original_name' => 'old.jpg', 'stored_name' => 'old.jpg', 'path' => 'media/old.jpg', 'mime_type' => 'image/jpeg', 'file_size' => 900000]);

    expect($media->thumbUrl())->toBe($media->url());

    $this->artisan('foursquare:optimize-media')->expectsOutputToContain('Images optimisées : 1')->assertSuccessful();
    expect($media->fresh()->width)->toBe(1600)
        ->and($media->fresh()->thumb_path)->toBe('media/thumbs/old.webp');

    $this->artisan('foursquare:optimize-media')->expectsOutputToContain('Images optimisées : 0')->assertSuccessful();
});

it('keeps public reads out of the host edge cache, which nothing purges on publish', function () {
    $miss = $this->getJson('/api/v1/news')->assertOk()->assertHeader('X-Cache', 'MISS');
    $hit = $this->getJson('/api/v1/news')->assertOk()->assertHeader('X-Cache', 'HIT');

    foreach ([$miss, $hit] as $response) {
        expect($response->headers->get('Cache-Control'))
            ->toContain('no-cache')
            ->toContain('private')
            ->not->toContain('public')
            ->not->toContain('max-age');
    }
});
