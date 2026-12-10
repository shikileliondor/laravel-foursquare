<?php

namespace App\Models;

use App\Models\Concerns\RefreshesPublicCache;
use App\Support\Audience;
use App\Support\Perimeter;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushNotification extends Model
{
    use HasUuids, RefreshesPublicCache;

    public const TYPES = ['GENERAL', 'NEWS', 'EVENT', 'POLL', 'DAILY_VERSE', 'DAILY_MEDITATION'];

    /** Durée de présence dans l'historique du verset et de la méditation du jour. */
    public const DAILY_HISTORY_DAYS = 7;

    public const AUDIENCES = ['ALL', 'DISTRICT', 'CHURCH'];

    public const STATUSES = ['DRAFT', 'PENDING', 'PROCESSING', 'SENT', 'FAILED'];

    protected $table = 'push_notifications';

    protected $fillable = [
        'title', 'body', 'type', 'news_id', 'event_id', 'poll_id', 'daily_verse_id', 'daily_meditation_id', 'audience',
        'district_id', 'church_id', 'status', 'retry_count',
        'delivered_count', 'pruned_count', 'failed_count',
        'last_error', 'sent_at', 'expires_at', 'created_by',
    ];

    /**
     * Les defauts SQL ne sont pas relus apres un INSERT : sans ces valeurs,
     * l'API renverrait `null` pour des compteurs entiers a la creation.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'retry_count' => 0,
        'delivered_count' => 0,
        'pruned_count' => 0,
        'failed_count' => 0,
    ];

    /** @var array<string, string> */
    protected $casts = [
        'retry_count' => 'integer',
        'delivered_count' => 'integer',
        'pruned_count' => 'integer',
        'failed_count' => 'integer',
        'sent_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<News, $this>
     */
    public function news(): BelongsTo
    {
        return $this->belongsTo(News::class);
    }

    /**
     * @return BelongsTo<DailyVerse, $this>
     */
    public function dailyVerse(): BelongsTo
    {
        return $this->belongsTo(DailyVerse::class);
    }

    /**
     * @return BelongsTo<DailyMeditation, $this>
     */
    public function dailyMeditation(): BelongsTo
    {
        return $this->belongsTo(DailyMeditation::class);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Poll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /**
     * Ce que l'application garde dans son historique : une notification
     * disparaît à sa date d'expiration, avec la fin de l'événement ou du
     * sondage lié, quand son actualité n'est plus publiée, quand son contenu
     * est supprimé, ou après quelques jours pour le verset et la méditation
     * du jour. Le panel la garde.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleInHistory(Builder $query): Builder
    {
        $now = now();

        return $query->where('status', 'SENT')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->where(fn (Builder $q) => $q
                ->where('type', 'GENERAL')
                ->orWhere(fn (Builder $q) => $q->where('type', 'NEWS')
                    ->whereHas('news', fn (Builder $news) => $news->published()))
                ->orWhere(fn (Builder $q) => $q->where('type', 'EVENT')
                    ->whereHas('event', fn (Builder $event) => $event->published()->where('end_at', '>', $now)))
                ->orWhere(fn (Builder $q) => $q->where('type', 'POLL')
                    ->whereHas('poll', fn (Builder $poll) => $poll->where('status', 'PUBLISHED')->where('closes_at', '>', $now)))
                ->orWhere(fn (Builder $q) => $q->where('sent_at', '>', $now->copy()->subDays(self::DAILY_HISTORY_DAYS))
                    ->where(fn (Builder $q) => $q
                        ->where(fn (Builder $q) => $q->where('type', 'DAILY_VERSE')->whereHas('dailyVerse'))
                        ->orWhere(fn (Builder $q) => $q->where('type', 'DAILY_MEDITATION')->whereHas('dailyMeditation')))));
    }

    /**
     * Date à laquelle la notification quittera l'historique, quand elle est
     * connue d'avance : l'application s'en sert pour ses copies locales.
     */
    public function visibleUntil(): ?CarbonInterface
    {
        $limit = match ($this->type) {
            'EVENT' => $this->event?->end_at,
            'POLL' => $this->poll?->closes_at,
            'DAILY_VERSE', 'DAILY_MEDITATION' => $this->sent_at?->copy()->addDays(self::DAILY_HISTORY_DAYS),
            default => null,
        };

        return collect([$this->expires_at, $limit])->filter()->min();
    }

    /**
     * Historique visible des fidèles de cette église.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeRelevantTo(Builder $query, ?Church $church): Builder
    {
        return Audience::relevantTo($query, $church, 'audience', 'ALL');
    }

    /**
     * Ce que l'administrateur gère, selon son périmètre.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        return Perimeter::restrictContent($query, $user, 'audience');
    }

    /**
     * État d'envoi résumé pour le panel (versets, méditations).
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'delivered_count' => $this->delivered_count,
            'pruned_count' => $this->pruned_count,
            'failed_count' => $this->failed_count,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'last_error' => $this->last_error,
        ];
    }
}
