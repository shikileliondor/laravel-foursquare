<?php

namespace App\Models;

use App\Models\Concerns\RefreshesPublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Contenus rattachés à une église locale. */
abstract class ChurchContent extends Model
{
    use HasUuids, RefreshesPublicCache;

    public const STATUSES = ['DRAFT', 'PUBLISHED', 'ARCHIVED'];

    /** @template T of self
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        return $query->whereIn('church_id', Church::query()->manageableBy($user)->select('churches.id'));
    }
}
