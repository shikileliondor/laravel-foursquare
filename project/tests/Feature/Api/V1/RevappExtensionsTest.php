<?php

use App\Models\Church;
use App\Models\Course;
use App\Models\CourseDocument;
use App\Models\District;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Poll;
use App\Models\User;
use App\Support\Perimeter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $district = District::create(['name' => 'Côtière']);
    $this->church = Church::create(['name' => 'Niangon Révélation', 'slug' => 'eglise-foursquare-niangon-revelation', 'district_id' => $district->id]);
    $this->otherChurch = Church::create(['name' => 'Autre église', 'district_id' => $district->id]);
    $this->admin = User::factory()->create(['role' => 'CHURCH_ADMIN', 'status' => 'ACTIVE', 'church_id' => $this->church->id, 'can_view_registrations' => true]);
});

function revappEvent(Church $church, array $overrides = []): Event
{
    return Event::create($overrides + [
        'title' => 'Formation',
        'description' => 'Programme',
        'scope_type' => 'CHURCH',
        'church_id' => $church->id,
        'start_at' => now()->addWeek(),
        'end_at' => now()->addWeek()->addDay(),
        'status' => 'PUBLISHED',
        'registration_enabled' => true,
    ]);
}

it('validates custom answers, preserves their labels and enforces capacity and perimeter', function () {
    $event = revappEvent($this->church);
    $foreign = revappEvent($this->otherChurch);
    Sanctum::actingAs($this->admin);
    $settings = [
        'registration_capacity' => 1,
        'registration_deadline' => now()->addDays(2)->toIso8601String(),
        'registration_confirmation' => 'À bientôt !',
        'registration_fields' => [
            ['label' => 'Transport', 'type' => 'boolean', 'required' => true],
            ['label' => 'Horaire', 'type' => 'select', 'required' => false, 'options' => ['Matin', 'Soir']],
        ],
    ];
    $this->patchJson('/api/v1/admin/events/'.$foreign->id, $settings)->assertForbidden();
    $response = $this->patchJson('/api/v1/admin/events/'.$event->id, $settings)->assertOk();
    $transport = $response->json('data.registration_fields.0.id');
    $horaire = $response->json('data.registration_fields.1.id');
    $version = $response->json('data.registration_form_version');
    $this->getJson('/api/v1/events/'.$event->slug)->assertOk()
        ->assertJsonPath('data.registration_fields.0.id', $transport)
        ->assertJsonPath('data.registration_places_remaining', 1)
        ->assertJsonMissingPath('data.registrations_count');

    $body = ['full_name' => 'Jean Kouassi', 'phone' => '+2250708091011', 'registration_form_version' => $version];
    $register = '/api/v1/events/'.$event->id.'/register';
    $this->postJson($register, array_replace($body, ['registration_form_version' => str_repeat('0', 64)]))
        ->assertConflict()->assertJsonPath('error.code', 'REGISTRATION_FORM_CHANGED');
    $this->postJson($register, $body)->assertUnprocessable()->assertJsonValidationErrors('answers.'.$transport, 'error.fields');
    $this->postJson($register, $body + ['answers' => [$transport => false, $horaire => 'Midi']])->assertUnprocessable();
    $this->postJson($register, $body + ['answers' => [$transport => false, $horaire => 'Matin']])->assertCreated()
        ->assertJsonPath('data.message', 'À bientôt !')->assertJsonMissingPath('data.answers');
    $this->postJson($register, array_replace($body, ['phone' => '+2250708091022']))->assertConflict()->assertJsonPath('error.code', 'EVENT_FULL');
    $this->getJson('/api/v1/events/'.$event->slug)->assertOk()
        ->assertJsonPath('data.registration_open', false)->assertJsonPath('data.registration_places_remaining', 0);
    $this->patchJson('/api/v1/admin/events/'.$event->id, ['registration_fields' => []])->assertOk();
    $this->getJson('/api/v1/admin/registrations?event_id='.$event->id)->assertOk()
        ->assertJsonPath('data.0.answers.0.label', 'Transport')->assertJsonPath('data.0.answers.0.value', false)
        ->assertJsonPath('data.0.answers.1.value', 'Matin');
});

it('rejects registrations after an event deadline and includes overlaps in calendar periods', function () {
    $event = revappEvent($this->church, [
        'start_at' => '2030-01-31 18:00:00', 'end_at' => '2030-02-02 16:00:00',
        'registration_deadline' => now()->subDay(),
    ]);
    revappEvent($this->church, ['start_at' => '2030-03-01 00:00:00', 'end_at' => '2030-03-02 16:00:00']);
    $this->getJson('/api/v1/events?from=2030-02-01&to=2030-02-28&church_id='.$this->church->id)
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $event->id);
    $this->getJson('/api/v1/events?from=2030-02-01')->assertUnprocessable();
    $this->postJson('/api/v1/events/'.$event->id.'/register', ['full_name' => 'Jean Kouassi', 'phone' => '+2250708091011'])
        ->assertConflict()->assertJsonPath('error.code', 'REGISTRATION_CLOSED');
});

it('records anonymous votes by installation and publishes aggregate results after closing', function () {
    Sanctum::actingAs($this->admin);
    $poll = $this->postJson('/api/v1/admin/polls', [
        'church_id' => $this->church->id, 'title' => 'Choix du thème', 'status' => 'PUBLISHED',
        'opens_at' => now()->subHour()->toIso8601String(), 'closes_at' => now()->addHour()->toIso8601String(),
        'results_published' => true,
        'questions' => [
            ['label' => 'Thème', 'type' => 'single', 'choices' => ['Prière', 'Doctrine']],
            ['label' => 'Disponibilités', 'type' => 'multiple', 'choices' => ['Samedi', 'Dimanche']],
        ],
    ])->assertCreated()->json('data');
    $url = '/api/v1/polls/'.$poll['id'];
    $this->getJson('/api/v1/polls?for_church_id='.$this->otherChurch->id)->assertOk()->assertJsonCount(0, 'data');
    $body = ['installation_id' => (string) Str::uuid(), 'question_version' => $poll['question_version']];
    $this->postJson($url.'/vote', $body + ['answers' => [[0, 1], [0]]])->assertUnprocessable();
    $this->postJson($url.'/vote', $body + ['answers' => [[1], [0, 1]]])->assertCreated();
    $this->postJson($url.'/vote', $body + ['answers' => [[1], [0]]])->assertConflict()->assertJsonPath('error.code', 'ALREADY_VOTED');
    $this->getJson($url.'/results')->assertNotFound();
    $this->getJson($url)->assertOk()->assertJsonPath('data.results_available', false);
    $this->getJson('/api/v1/admin/polls/'.$poll['id'].'/results')->assertOk()->assertJsonPath('data.total', 1);
    $this->patchJson('/api/v1/admin/polls/'.$poll['id'], ['questions' => [
        ['label' => 'Autre question', 'type' => 'single', 'choices' => ['A', 'B']],
    ]])->assertUnprocessable();
    $this->travel(2)->hours();
    $this->getJson($url.'/results')->assertOk()->assertJsonPath('data.questions.0.choices.1.percentage', 100)
        ->assertJsonPath('data.questions.1.choices.1.votes', 1);
});

it('publishes only approved PDFs and uses published events from the same church as course sessions', function () {
    Storage::fake('local');
    Sanctum::actingAs($this->admin);
    $session = revappEvent($this->church);
    $other = revappEvent($this->otherChurch);
    $payload = ['church_id' => $this->church->id, 'title' => 'Découvrir la Bible', 'description' => 'Introduction', 'status' => 'PUBLISHED'];
    $this->postJson('/api/v1/admin/courses', array_replace($payload, ['church_id' => $this->otherChurch->id]))->assertUnprocessable();
    $this->postJson('/api/v1/admin/courses', $payload + ['event_ids' => [$other->id]])->assertUnprocessable();
    $id = $this->postJson('/api/v1/admin/courses', $payload + ['event_ids' => [$session->id]])
        ->assertCreated()->assertJsonPath('data.sessions.0.id', $session->id)->json('data.id');
    $documents = '/api/v1/admin/courses/'.$id.'/documents';
    $pdf = UploadedFile::fake()->createWithContent('cours.pdf', "%PDF-1.4\n%%EOF");
    $document = $this->post($documents, ['title' => 'Chapitre 1', 'file' => $pdf], ['Accept' => 'application/json'])
        ->assertCreated()->json('data.id');
    $course = '/api/v1/courses/'.$id;
    $file = $course.'/documents/'.$document.'/file';
    $this->getJson($course)->assertOk()->assertJsonPath('data.sessions.0.id', $session->id)->assertJsonCount(0, 'data.documents');
    $this->get($file)->assertNotFound();
    $this->patchJson($documents.'/'.$document, ['is_published' => true, 'display_order' => 2])->assertOk();
    $this->getJson($course)->assertOk()->assertJsonPath('data.documents.0.title', 'Chapitre 1')
        ->assertJsonMissingPath('data.documents.0.path');
    $this->get($file)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get($file, ['Range' => 'bytes=0-4'])->assertStatus(206)->assertHeader('Accept-Ranges', 'bytes');
    $this->deleteJson('/api/v1/admin/events/'.$session->id)->assertConflict()->assertJsonPath('error.code', 'EVENT_USED_BY_COURSE');
    $this->patchJson('/api/v1/admin/courses/'.$id, ['event_ids' => []])->assertOk()->assertJsonCount(0, 'data.sessions');
    $this->deleteJson('/api/v1/admin/events/'.$session->id)->assertOk();
    Sanctum::actingAs(User::factory()->create(['role' => 'CHURCH_ADMIN', 'status' => 'ACTIVE', 'church_id' => $this->otherChurch->id]));
    $this->getJson($documents.'/'.$document.'/file')->assertForbidden();
});

it('requires separate grants to view and export pilot registrations and prevents account takeover through admin editing', function () {
    $event = revappEvent($this->church);
    $event->registrations()->create(['full_name' => '=Nom importé', 'phone' => '+2250708091033']);

    $operator = User::factory()->create(['role' => 'CHURCH_ADMIN', 'status' => 'ACTIVE', 'church_id' => $this->church->id]);
    Sanctum::actingAs($operator);
    $this->getJson('/api/v1/admin/registrations')->assertForbidden();
    $this->getJson('/api/v1/admin/events/'.$event->id)->assertOk()->assertJsonPath('data.registrations_count', 1);

    $national = User::factory()->create(['role' => 'NATIONAL_ADMIN', 'status' => 'ACTIVE']);
    Sanctum::actingAs($national);
    $this->getJson('/api/v1/admin/registrations')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/admin/registrations/export?event_id='.$event->id)->assertForbidden();
    $this->patchJson('/api/v1/admin/users/'.$operator->id, ['can_view_registrations' => true])->assertForbidden();

    $super = User::factory()->create(['role' => 'SUPER_ADMIN', 'status' => 'ACTIVE']);
    Sanctum::actingAs($super);
    $this->patchJson('/api/v1/admin/users/'.$operator->id, ['can_view_registrations' => true])->assertOk();
    Sanctum::actingAs($operator->refresh());
    $this->getJson('/api/v1/admin/registrations')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/admin/registrations/export')->assertForbidden();

    Sanctum::actingAs($national);
    $this->patchJson('/api/v1/admin/users/'.$operator->id, ['password' => 'AutreMotDePasse23'])->assertForbidden();

    Sanctum::actingAs($super);
    $this->patchJson('/api/v1/admin/users/'.$operator->id, ['can_export_registrations' => true])->assertOk();
    Sanctum::actingAs($operator->refresh());
    $csv = $this->get('/api/v1/admin/registrations/export')->assertOk()->streamedContent();
    expect($csv)->toContain("'=Nom importé")->toContain("'+2250708091033");
    $this->deleteJson('/api/v1/admin/events/'.$event->id)->assertConflict()->assertJsonPath('error.code', 'EVENT_HAS_PRIVATE_REGISTRATIONS');

    Sanctum::actingAs($super);
    $this->patchJson('/api/v1/admin/users/'.$operator->id, ['can_view_registrations' => false])
        ->assertOk()->assertJsonPath('data.can_export_registrations', false);
});

it('uses a course-only catalogue of categories', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'NATIONAL_ADMIN', 'status' => 'ACTIVE']));
    $eventCategory = EventCategory::create(['name' => 'Culte']);
    $category = $this->postJson('/api/v1/admin/course-categories', ['name' => 'Fondements'])
        ->assertCreated()->json('data.id');

    $body = ['church_id' => $this->church->id, 'title' => 'Découvrir la Bible', 'description' => 'Introduction'];
    $this->postJson('/api/v1/admin/courses', $body + ['category_id' => $eventCategory->id])->assertUnprocessable();
    $this->postJson('/api/v1/admin/courses', $body + ['category_id' => $category])->assertCreated()
        ->assertJsonPath('data.category.name', 'Fondements');
});

it('cleans orphan PDFs without touching new or referenced files', function () {
    $disk = Storage::fake('local');
    Sanctum::actingAs($this->admin);
    $id = $this->postJson('/api/v1/admin/courses', [
        'church_id' => $this->church->id, 'title' => 'Formation', 'description' => 'Programme',
    ])->assertCreated()->json('data.id');
    $reference = 'course-pdfs/'.Str::uuid().'.pdf';
    $orphan = 'course-pdfs/'.Str::uuid().'.pdf';
    $recent = 'course-pdfs/'.Str::uuid().'.pdf';
    foreach ([$reference, $orphan, $recent] as $path) {
        $disk->put($path, '%PDF-1.4');
    }
    touch($disk->path($reference), now()->subDays(2)->timestamp);
    touch($disk->path($orphan), now()->subDays(2)->timestamp);
    CourseDocument::forceCreate(['course_id' => $id, 'title' => 'Exercices', 'path' => $reference, 'file_size' => 8]);
    $this->artisan('courses:prune-documents', ['--dry-run' => true])->expectsOutput($orphan)->assertSuccessful();
    $disk->assertExists($orphan);
    $this->artisan('courses:prune-documents')->assertSuccessful();
    $disk->assertMissing($orphan);
    $disk->assertExists([$reference, $recent]);
});

it('exposes pilot shortcut visibility and restricts changes to authorized church admins', function () {
    $pilot = '/api/v1/churches/'.$this->church->slug;
    $admin = '/api/v1/admin/churches/'.$this->church->id;
    $course = Course::create(['church_id' => $this->church->id, 'title' => 'Formation', 'description' => 'Programme', 'status' => 'PUBLISHED']);

    $this->getJson($pilot)->assertOk()
        ->assertJsonPath('data.show_polls', true)
        ->assertJsonPath('data.show_courses', true);
    $this->getJson('/api/v1/churches/'.$this->otherChurch->slug)->assertOk()
        ->assertJsonPath('data.show_polls', false)
        ->assertJsonPath('data.show_courses', false);

    $this->patchJson($admin, ['show_polls' => false])->assertUnauthorized();
    Sanctum::actingAs(User::factory()->create(['role' => 'CHURCH_ADMIN', 'status' => 'ACTIVE', 'church_id' => $this->otherChurch->id]));
    $this->patchJson($admin, ['show_courses' => false])->assertForbidden();

    Sanctum::actingAs($this->admin);
    $this->patchJson($admin, ['show_courses' => 'false'])->assertUnprocessable();
    $this->patchJson($admin, ['show_courses' => false])->assertOk()
        ->assertJsonPath('data.show_courses', false)
        ->assertJsonPath('data.show_polls', true);
    $this->getJson($pilot)->assertOk()->assertJsonPath('data.show_courses', false);
    $this->getJson('/api/v1/courses/'.$course->id)->assertOk()->assertJsonPath('data.id', $course->id);
});

it('shows only the newest active poll on the pilot home and refreshes its cached visibility', function () {
    $this->freezeTime();
    $poll = fn (array $overrides) => Poll::create($overrides + [
        'church_id' => $this->church->id,
        'title' => 'Sondage pilote',
        'status' => 'PUBLISHED',
        'opens_at' => now()->subHour(),
        'closes_at' => now()->addHour(),
        'questions' => [['label' => 'Thème', 'type' => 'single', 'choices' => ['A', 'B']]],
    ]);

    $poll(['title' => 'Sondage précédent']);
    $newest = $poll(['title' => 'Dernier sondage ouvert', 'opens_at' => now()->subMinutes(20)]);
    $poll(['title' => 'Brouillon récent', 'status' => 'DRAFT', 'opens_at' => now()->subMinutes(10)]);
    $poll(['title' => 'Sondage clôturé', 'opens_at' => now()->subMinutes(5), 'closes_at' => now()]);
    $poll(['title' => 'Sondage à venir', 'opens_at' => now()->addMinutes(5)]);
    $poll(['church_id' => $this->otherChurch->id, 'opens_at' => now()->subMinute()]);

    $home = '/api/v1/home?for_church_id='.$this->church->id;
    $this->getJson($home)->assertOk()->assertJsonPath('data.active_poll', [
        'id' => $newest->id,
        'title' => $newest->title,
        'closes_at' => $newest->closes_at->toIso8601String(),
    ]);
    $this->getJson($home)->assertOk()->assertHeader('X-Cache', 'HIT');
    $this->getJson('/api/v1/home')->assertOk()->assertJsonPath('data.active_poll', null);
    $this->getJson('/api/v1/home?for_church_id='.$this->otherChurch->id)->assertOk()->assertJsonPath('data.active_poll', null);

    Sanctum::actingAs($this->admin);
    $admin = '/api/v1/admin/churches/'.$this->church->id;
    $this->patchJson($admin, ['show_polls' => false])->assertOk()->assertJsonPath('data.show_polls', false);
    $this->getJson($home)->assertOk()->assertHeader('X-Cache', 'MISS')
        ->assertJsonPath('data.church.show_polls', false)
        ->assertJsonPath('data.active_poll', null);
    $this->getJson('/api/v1/polls/'.$newest->id)->assertOk()->assertJsonPath('data.id', $newest->id);

    $this->patchJson($admin, ['show_polls' => true])->assertOk();
    $this->getJson($home)->assertOk()->assertJsonPath('data.active_poll.id', $newest->id);
});

it('opens the polls and courses menus only to admins who manage the pilot church', function () {
    $modules = fn (array $attributes) => Perimeter::modules(User::factory()->create($attributes + ['status' => 'ACTIVE']));

    expect($modules(['role' => 'CHURCH_ADMIN', 'church_id' => $this->church->id]))->toContain('polls', 'courses')
        ->and($modules(['role' => 'DISTRICT_ADMIN', 'district_id' => $this->church->district_id]))->toContain('polls', 'courses')
        ->and($modules(['role' => 'NATIONAL_ADMIN']))->toContain('polls', 'courses')
        ->and($modules(['role' => 'CHURCH_ADMIN', 'church_id' => $this->otherChurch->id]))->not->toContain('polls')->not->toContain('courses')
        ->and($modules(['role' => 'DISTRICT_ADMIN', 'district_id' => District::create(['name' => 'Nord'])->id]))->not->toContain('polls');

    $this->church->update(['slug' => 'autre-slug']);
    expect($modules(['role' => 'SUPER_ADMIN']))->not->toContain('polls')->not->toContain('courses')
        ->toContain('dashboard', 'churches', 'settings');
});
