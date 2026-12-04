<?php

namespace App\Http\Resources;

use App\Models\PushNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PushNotification
 */
class PushNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'type' => $this->type,
            'news_id' => $this->news_id,
            'event_id' => $this->event_id,
            'poll_id' => $this->poll_id,
            'daily_verse_id' => $this->daily_verse_id,
            'daily_meditation_id' => $this->daily_meditation_id,
            'audience' => $this->audience,
            'district_id' => $this->district_id,
            'church_id' => $this->church_id,
            'status' => $this->status,
            'retry_count' => $this->retry_count,
            'delivered_count' => $this->delivered_count,
            'pruned_count' => $this->pruned_count,
            'failed_count' => $this->failed_count,
            'last_error' => $this->last_error,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
