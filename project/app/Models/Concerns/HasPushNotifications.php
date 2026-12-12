<?php

namespace App\Models\Concerns;

use App\Models\PushNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Contenu (actualité, événement, sondage) que l'on annonce par notification
 * push. Voir App\Services\ContentPushPublisher.
 */
trait HasPushNotifications
{
    /**
     * @return HasMany<PushNotification, $this>
     */
    public function pushNotifications(): HasMany
    {
        return $this->hasMany(PushNotification::class);
    }

    /**
     * La plus récente, affichée dans le panel.
     *
     * @return HasOne<PushNotification, $this>
     */
    public function pushNotification(): HasOne
    {
        return $this->hasOne(PushNotification::class)->latestOfMany('created_at');
    }

    /**
     * En ligne : les fidèles peuvent l'ouvrir depuis la notification.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    abstract public function scopeLive(Builder $query): Builder;
}
