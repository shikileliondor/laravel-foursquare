<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\DescribesSource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\RegistrationFields;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin Event
 */
class EventResource extends JsonResource
{
    use DescribesSource;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $admin = $request->routeIs('v1.admin.*');
        $form = $admin || $request->routeIs('v1.events.show');
        $fields = $this->registration_fields ?? [];
        $count = $this->resource->getAttribute('registration_count') ?? $this->resource->getAttribute('registrations_count');
        $places = $this->registration_capacity !== null && $count !== null
            ? max(0, $this->registration_capacity - (int) $count)
            : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'scope_type' => $this->scope_type,
            'district_id' => $this->district_id,
            'church_id' => $this->church_id,
            'source' => $this->source(),
            'category_id' => $this->category_id,
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'organizer_name' => $this->organizer_name,
            'start_at' => $this->start_at->toIso8601String(),
            'end_at' => $this->end_at->toIso8601String(),
            'time_status' => $this->timeStatus(),
            'venue_name' => $this->venue_name,
            'address' => $this->address,
            'commune' => $this->commune,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'contact_phone' => $this->contact_phone,
            'official_whatsapp' => $this->official_whatsapp,
            'priority' => $this->priority,
            'is_featured' => $this->is_featured,
            'status' => $this->status,
            'notify_subscribers' => $this->when($admin, $this->notify_subscribers),
            'notified_at' => $this->when($admin, fn () => $this->notified_at?->toIso8601String()),
            'registration_enabled' => (bool) $this->registration_enabled,
            'registration_open' => $this->registrationOpen() && $places !== 0,
            'registration_deadline' => $this->registration_deadline?->toIso8601String(),
            'registration_capacity' => $this->registration_capacity,
            'registration_places_remaining' => $places,
            'registration_fields' => $this->when($form, $fields),
            'registration_form_version' => $this->when($form, fn () => RegistrationFields::version($fields)),
            'can_export_participants' => $this->when($admin && $request->user() instanceof User,
                fn () => Gate::allows('exportForEvent', [EventRegistration::class, $this->resource])),
            'registration_confirmation' => $this->when($request->routeIs('v1.admin.events.*'), $this->registration_confirmation),
            'registrations_count' => $this->when($admin && $count !== null, $count),
            'cover_media_id' => $this->cover_media_id,
            'cover' => MediaResource::make($this->whenLoaded('cover')),
        ];
    }
}
