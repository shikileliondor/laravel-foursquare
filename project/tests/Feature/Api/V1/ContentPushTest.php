<?php

use App\Models\Church;
use App\Models\District;
use App\Models\News;
use App\Models\PushNotification;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->district = District::create(['name' => 'Côtière']);
    $this->church = Church::create(['name' => 'Niangon Révélation', 'district_id' => $this->district->id]);
    Sanctum::actingAs(User::factory()->create(['role' => 'SUPER_ADMIN', 'status' => 'ACTIVE']));
});

it('notifies once when a news item is published with the box checked, to its audience', function () {
    $id = $this->postJson('/api/v1/admin/news', [
        'title' => 'Convention nationale', 'content' => '<p>Rendez-vous   à <b>Abidjan</b>.</p>',
        'scope_type' => 'CHURCH', 'church_id' => $this->church->id, 'notify_subscribers' => true, 'status' => 'PUBLISHED',
    ])->assertCreated()->assertJsonPath('data.notify_subscribers', true)->json('data.id');

    $notification = PushNotification::sole();
    expect($notification->only(['type', 'news_id', 'audience', 'church_id', 'district_id', 'title', 'body']))->toBe([
        'type' => 'NEWS', 'news_id' => $id, 'audience' => 'CHURCH', 'church_id' => $this->church->id, 'district_id' => null,
        'title' => 'Convention nationale', 'body' => 'Rendez-vous à Abidjan.',
    ])->and($notification->status)->not->toBe('DRAFT')
        ->and(News::find($id)->notified_at)->not->toBeNull();

    $this->patchJson("/api/v1/admin/news/{$id}", ['title' => 'Convention (corrigée)', 'notify_subscribers' => true])->assertOk();
    expect(PushNotification::count())->toBe(1);
});

it('sends nothing without the box, and waits for drafts and scheduled news', function () {
    $this->postJson('/api/v1/admin/news', ['title' => 'Sans envoi', 'content' => 'x', 'scope_type' => 'NATIONAL', 'status' => 'PUBLISHED'])->assertCreated();
    $draft = $this->postJson('/api/v1/admin/news', ['title' => 'Brouillon', 'content' => 'x', 'scope_type' => 'NATIONAL', 'status' => 'DRAFT', 'notify_subscribers' => true])->json('data.id');
    $this->postJson('/api/v1/admin/news', [
        'title' => 'Programmée', 'content' => 'x', 'scope_type' => 'DISTRICT', 'district_id' => $this->district->id,
        'notify_subscribers' => true, 'status' => 'PUBLISHED', 'published_at' => now()->addHour()->toIso8601String(),
    ])->assertCreated();
    expect(PushNotification::count())->toBe(0);

    $this->patchJson("/api/v1/admin/news/{$draft}", ['status' => 'PUBLISHED'])->assertOk();
    expect(PushNotification::where('news_id', $draft)->count())->toBe(1);

    $this->artisan('foursquare:publish-content-notifications')->expectsOutputToContain('envoyées : 0')->assertSuccessful();
    $this->travel(2)->hours();
    $this->artisan('foursquare:publish-content-notifications')->expectsOutputToContain('envoyées : 1')->assertSuccessful();
    $this->artisan('foursquare:publish-content-notifications')->expectsOutputToContain('envoyées : 0')->assertSuccessful();

    expect(PushNotification::where('title', 'Programmée')->sole()->only(['audience', 'district_id']))
        ->toBe(['audience' => 'DISTRICT', 'district_id' => $this->district->id]);
});

it('announces an upcoming event with its date and place, never a past one', function () {
    $event = fn (array $attributes) => $this->postJson('/api/v1/admin/events', $attributes + [
        'title' => 'Culte de louange', 'description' => 'Programme', 'scope_type' => 'NATIONAL', 'status' => 'PUBLISHED',
        'notify_subscribers' => true, 'venue_name' => 'Temple central', 'commune' => 'Yopougon',
    ])->assertCreated();

    $event(['start_at' => '2030-01-12T09:00:00+00:00', 'end_at' => '2030-01-12T12:00:00+00:00']);
    $event(['title' => 'Passé', 'start_at' => now()->subDays(2)->toIso8601String(), 'end_at' => now()->subDay()->toIso8601String()]);

    expect(PushNotification::sole()->only(['type', 'audience', 'title', 'body']))->toBe([
        'type' => 'EVENT', 'audience' => 'ALL', 'title' => 'Culte de louange', 'body' => 'Le 12 janv. 2030 à 9h00 · Temple central, Yopougon',
    ]);
});
