<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\DescribesSource;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin News
 */
class NewsResource extends JsonResource
{
    use DescribesSource;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->when($request->routeIs('*.show') || $request->boolean('full'), $this->content),
            'scope_type' => $this->scope_type,
            'district_id' => $this->district_id,
            'church_id' => $this->church_id,
            'source' => $this->source(),
            'category_id' => $this->category_id,
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'priority' => $this->priority,
            'is_featured' => $this->is_featured,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'notify_subscribers' => $this->when($request->routeIs('v1.admin.*'), $this->notify_subscribers),
            'notified_at' => $this->when($request->routeIs('v1.admin.*'), fn () => $this->notified_at?->toIso8601String()),
            'cover_media_id' => $this->cover_media_id,
            'cover' => MediaResource::make($this->whenLoaded('cover')),
        ];
    }
}
