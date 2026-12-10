<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RefreshesPublicCache;
use App\Support\Audience;
use App\Support\Perimeter;
use App\Support\Sql;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property list<array{id: string, label: string, type: string, required: bool, options?: list<string>}>|null $registration_fields */
class Event extends Model
{
    use HasSlug, HasUuids, RefreshesPublicCache;

    public const SCOPES = ['NATIONAL', 'DISTRICT', 'CHURCH'];

    public const PRIORITIES = ['NORMAL', 'IMPORTANT', 'URGENT'];

    public const STATUSES = ['DRAFT', 'PUBLISHED', 'CANCELLED', 'ARCHIVED'];

    protected $fillable = [
        'title', 'slug', 'description', 'cover_media_id', 'scope_type',
        'district_id', 'church_id', 'organizer_name', 'start_at', 'end_at',
        'venue_name', 'address', 'commune', 'latitude', 'longitude',
        'contact_phone', 'official_whatsapp', 'priority', 'is_featured', 'status', 'created_by',
        'category_id', 'registration_enabled', 'registration_fields', 'registration_deadline',
        'registration_capacity', 'registration_confirmation', 'notify_subscribers',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_featured' => 'boolean',
        'registration_enabled' => 'boolean',
        'registration_fields' => 'array',
        'registration_deadline' => 'datetime',
        'registration_capacity' => 'integer',
        'registration_access_restricted' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'notify_subscribers' => 'boolean',
        'notified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $event): void {
            if (! $event->registration_access_restricted && $event->scope_type === 'CHURCH' && $event->church_id !== null
                && ($event->isDirty(['scope_type', 'church_id']) || ! $event->exists)
                && Church::query()->revappPilot()->whereKey($event->church_id)->exists()) {
                $event->registration_access_restricted = true;
            }
        });
    }

    public function requiresRegistrationPermission(): bool
    {
        return (bool) $this->registration_access_restricted || ($this->scope_type === 'CHURCH' && $this->church !== null
            && $this->church->slug === config('foursquare.revapp_pilot_church_slug'));
    }

    /**
     * Computed, never stored: UPCOMING | ONGOING | PAST.
     */
    public function timeStatus(): string
    {
        $now = now();

        return match (true) {
            $this->start_at > $now => 'UPCOMING',
            $this->end_at < $now => 'PAST',
            default => 'ONGOING',
        };
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return BelongsTo<Church, $this>
     */
    public function church(): BelongsTo
    {
        return $this->belongsTo(Church::class);
    }

    /**
     * @return BelongsTo<EventCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class);
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /** @return BelongsToMany<Course, $this> */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class);
    }

    /**
     * Contenu destiné aux fidèles de cette église (national, district, église).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeRelevantTo(Builder $query, ?Church $church): Builder
    {
        return Audience::relevantTo($query, $church);
    }

    /**
     * Inscription possible : activée, événement publié et pas encore terminé.
     */
    public function registrationOpen(): bool
    {
        $now = now();

        return $this->registration_enabled && $this->status === 'PUBLISHED' && $this->end_at > $now
            && ($this->registration_deadline === null || $this->registration_deadline > $now);
    }

    /**
     * Ce que l'administrateur gère, selon son périmètre.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        return Perimeter::restrictContent($query, $user, 'scope_type');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeUnrestrictedRegistrations(Builder $query): Builder
    {
        return $query->where('registration_access_restricted', false)
            ->whereDoesntHave('church', fn (Builder $church) => $church->revappPilot());
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'PUBLISHED');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeTimeStatus(Builder $query, ?string $status): Builder
    {
        $now = now();

        return match (strtoupper((string) $status)) {
            'UPCOMING' => $query->where('start_at', '>', $now),
            'ONGOING' => $query->where('start_at', '<=', $now)->where('end_at', '>=', $now),
            'PAST' => $query->where('end_at', '<', $now),
            default => $query,
        };
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';
        $op = Sql::like();

        return $query->where(fn (Builder $q) => $q->where('title', $op, $like)
            ->orWhere('description', $op, $like)
            ->orWhere('venue_name', $op, $like));
    }
}
