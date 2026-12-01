<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends ChurchContent
{
    protected $fillable = ['church_id', 'category_id', 'cover_media_id', 'title', 'description', 'objectives',
        'trainer', 'level', 'duration', 'requirements', 'programme', 'status'];

    protected $attributes = ['status' => 'DRAFT'];

    /** @return BelongsTo<CourseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /** @return BelongsToMany<Event, $this> */
    public function sessions(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)->withCount('registrations as registration_count')->orderBy('events.start_at');
    }

    /** @return HasMany<CourseDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(CourseDocument::class)->orderBy('display_order')->orderBy('id');
    }
}
