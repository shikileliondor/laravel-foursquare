<?php

namespace App\Http\Resources;

use App\Models\Poll;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Poll */
class PollResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'church_id' => $this->church_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'is_open' => $this->isOpen(),
            'opens_at' => $this->opens_at->toIso8601String(),
            'closes_at' => $this->closes_at->toIso8601String(),
            'question_version' => $this->questionVersion(),
            'questions' => $this->questions,
            'results_published' => $this->when($request->routeIs('v1.admin.*'), $this->results_published),
            'results_available' => $this->hasPublicResults(),
            'votes_count' => $this->whenCounted('votes'),
        ];
    }
}
