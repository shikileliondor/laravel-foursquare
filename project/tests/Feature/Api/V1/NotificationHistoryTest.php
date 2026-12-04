<?php

use App\Models\Church;
use App\Models\District;
use App\Models\Event;
use App\Models\News;
use App\Models\Poll;
use App\Models\PushNotification;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $district = District::create(['name' => 'Côtière']);
    $this->church = Church::create(['name' => 'Niangon Révélation', 'slug' => 'eglise-foursquare-niangon-revelation', 'district_id' => $district->id]);
    $this->otherChurch = Church::create(['name' => 'Autre église', 'district_id' => $district->id]);
});

function historyPoll(Church $church, array $overrides = []): Poll
{
    return Poll::create($overrides + [
        'church_id' => $church->id,
        'title' => 'Sondage',
        'status' => 'PUBLISHED',
        'opens_at' => now()->subHour(),
        'closes_at' => now()->addDay(),
        'questions' => [['label' => 'Thème', 'type' => 'single', 'choices' => ['A', 'B']]],
    ]);
}

function historyEvent(array $overrides = []): Event
{
    return Event::create($overrides + [
        'title' => 'Convention',
        'description' => 'Programme',
        'scope_type' => 'NATIONAL',
        'start_at' => now()->addDay(),
        'end_at' => now()->addDays(2),
        'status' => 'PUBLISHED',
    ]);
}

function sentNotification(string $title, array $attributes = []): PushNotification
{
    return PushNotification::create($attributes + [
        'title' => $title, 'body' => 'x', 'audience' => 'ALL', 'status' => 'SENT', 'sent_at' => now()->subHour(),
    ]);
}

it('keeps only the notifications that are still relevant in the public history', function () {
    $event = historyEvent();
    $poll = historyPoll($this->church);
    $news = News::create(['title' => 'Annonce', 'content' => '<p>x</p>', 'scope_type' => 'NATIONAL', 'status' => 'PUBLISHED', 'published_at' => now()->subDay()]);

    sentNotification('Général', ['type' => 'GENERAL']);
    sentNotification('Actualité', ['type' => 'NEWS', 'news_id' => $news->id]);
    sentNotification('Événement', ['type' => 'EVENT', 'event_id' => $event->id]);
    sentNotification('Sondage', ['type' => 'POLL', 'poll_id' => $poll->id, 'audience' => 'CHURCH', 'church_id' => $this->church->id]);
    sentNotification('Verset', ['type' => 'DAILY_VERSE', 'sent_at' => now()->subDays(2)]);

    sentNotification('Expirée', ['type' => 'GENERAL', 'expires_at' => now()->subMinute()]);
    sentNotification('Événement passé', ['type' => 'EVENT', 'event_id' => historyEvent(['start_at' => now()->subDays(3), 'end_at' => now()->subDay()])->id]);
    sentNotification('Sondage clos', ['type' => 'POLL', 'poll_id' => historyPoll($this->church, ['closes_at' => now()->subMinute()])->id, 'audience' => 'CHURCH', 'church_id' => $this->church->id]);
    sentNotification('Actualité retirée', ['type' => 'NEWS', 'news_id' => News::create(['title' => 'Retirée', 'content' => 'x', 'scope_type' => 'NATIONAL', 'status' => 'DRAFT'])->id]);
    sentNotification('Événement supprimé', ['type' => 'EVENT']);
    sentNotification('Vieux verset', ['type' => 'DAILY_VERSE', 'sent_at' => now()->subDays(PushNotification::DAILY_HISTORY_DAYS + 1)]);
    sentNotification('Brouillon', ['type' => 'GENERAL', 'status' => 'DRAFT', 'sent_at' => null]);

    $titles = collect($this->getJson("/api/v1/notifications?for_church_id={$this->church->id}")->assertOk()->json('data'))
        ->keyBy('title');

    expect($titles->keys()->sort()->values()->all())->toBe(['Actualité', 'Général', 'Sondage', 'Verset', 'Événement'])
        ->and($titles['Sondage']['poll_id'])->toBe($poll->id)
        ->and($titles['Sondage']['expires_at'])->toBe($poll->closes_at->toIso8601String())
        ->and($titles['Événement']['expires_at'])->toBe($event->end_at->toIso8601String())
        ->and($titles['Général']['expires_at'])->toBeNull();
});

it('lets the earliest date win and hides expired notifications from other churches too', function () {
    $event = historyEvent();
    sentNotification('Rappel', ['type' => 'EVENT', 'event_id' => $event->id, 'expires_at' => now()->addHours(3)]);

    $this->getJson('/api/v1/notifications')->assertOk()
        ->assertJsonPath('data.0.expires_at', now()->addHours(3)->toIso8601String());

    $this->travel(4)->hours();
    $this->getJson('/api/v1/notifications')->assertOk()->assertJsonCount(0, 'data');
});

it('links a poll notification only to a poll of the targeted church', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'SUPER_ADMIN', 'status' => 'ACTIVE']));
    $poll = historyPoll($this->church);
    $payload = ['title' => 'Votre avis', 'body' => 'Répondez au sondage', 'type' => 'POLL', 'poll_id' => $poll->id];

    $this->postJson('/api/v1/admin/notifications', $payload)->assertUnprocessable()->assertJsonValidationErrors('audience', 'error.fields');
    $this->postJson('/api/v1/admin/notifications', $payload + ['audience' => 'ALL'])->assertUnprocessable()->assertJsonValidationErrors('audience', 'error.fields');
    $this->postJson('/api/v1/admin/notifications', $payload + ['audience' => 'CHURCH', 'church_id' => $this->otherChurch->id])
        ->assertUnprocessable()->assertJsonValidationErrors('poll_id', 'error.fields');
    $this->postJson('/api/v1/admin/notifications', array_replace($payload, ['audience' => 'CHURCH', 'church_id' => $this->church->id, 'poll_id' => null]))
        ->assertUnprocessable()->assertJsonValidationErrors('poll_id', 'error.fields');

    $this->postJson('/api/v1/admin/notifications', $payload + [
        'audience' => 'CHURCH', 'church_id' => $this->church->id, 'expires_at' => now()->addDay()->toIso8601String(),
    ])->assertCreated()->assertJsonPath('data.poll_id', $poll->id)->assertJsonPath('data.type', 'POLL');
});

it('requires the linked news or event for those types', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'SUPER_ADMIN', 'status' => 'ACTIVE']));

    $this->postJson('/api/v1/admin/notifications', ['title' => 'A', 'body' => 'B', 'type' => 'NEWS'])
        ->assertUnprocessable()->assertJsonValidationErrors('news_id', 'error.fields');
    $this->postJson('/api/v1/admin/notifications', ['title' => 'A', 'body' => 'B', 'type' => 'EVENT'])
        ->assertUnprocessable()->assertJsonValidationErrors('event_id', 'error.fields');
});
