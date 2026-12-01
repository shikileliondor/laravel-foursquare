<?php

namespace App\Http\Resources;

use App\Models\Course;
use App\Models\CourseDocument;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $admin = $request->routeIs('v1.admin.*');
        $sessions = fn () => $this->sessions->filter(fn (Event $event) => $event->scope_type === 'CHURCH'
            && $event->church_id === $this->church_id && ($admin || $event->status === 'PUBLISHED'))->values();

        return [
            'id' => $this->id,
            'church_id' => $this->church_id,
            'category_id' => $this->category_id,
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'cover_media_id' => $this->cover_media_id,
            'cover' => MediaResource::make($this->whenLoaded('cover')),
            'title' => $this->title,
            'description' => $this->description,
            'objectives' => $this->objectives,
            'trainer' => $this->trainer,
            'level' => $this->level,
            'duration' => $this->duration,
            'requirements' => $this->requirements,
            'programme' => $this->programme,
            'status' => $this->status,
            'event_ids' => $this->when($admin && $this->relationLoaded('sessions'), fn () => $sessions()->modelKeys()),
            'sessions' => $this->whenLoaded('sessions', fn () => EventResource::collection($sessions())),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents
                ->filter(fn (CourseDocument $document) => $admin || $document->is_published)
                ->map(fn (CourseDocument $document) => self::document($document, $admin))->values()),
        ];
    }

    /** @return array<string, mixed> */
    public static function document(CourseDocument $document, bool $admin): array
    {
        $result = [
            'id' => $document->id,
            'title' => $document->title,
            'file_size' => $document->file_size,
            'display_order' => $document->display_order,
            'url' => route($admin ? 'v1.admin.courses.documents.file' : 'v1.courses.documents.file', [
                'course' => $document->course_id, 'document' => $document->id,
            ]),
        ];

        return $admin ? $result + ['is_published' => $document->is_published] : $result;
    }
}
