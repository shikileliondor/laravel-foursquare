<?php

namespace App\Http\Resources;

use App\Models\Church;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Church
 */
class ChurchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pilot = $this->isRevappPilot();

        return [
            'id' => $this->id,
            'district_id' => $this->district_id,
            'is_revapp_pilot' => $pilot,
            'show_polls' => $pilot && $this->show_polls,
            'show_courses' => $pilot && $this->show_courses,
            'name' => $this->name,
            'slug' => $this->slug,
            'code' => $this->code,
            'pastor_name' => $this->pastor_name,
            // Toujours présents, à null quand rien n'est renseigné.
            'pastor_photo_media_id' => $this->pastor_photo_media_id,
            'pastor_photo' => MediaResource::make($this->pastorPhoto),
            'assistant_pastor_name' => $this->assistant_pastor_name,
            'assistant_pastor_photo_media_id' => $this->assistant_pastor_photo_media_id,
            'assistant_pastor_photo' => MediaResource::make($this->assistantPastorPhoto),
            'address' => $this->address,
            'city' => $this->city,
            'commune' => $this->commune,
            'quartier' => $this->quartier,
            'secretariat_phone' => $this->secretariat_phone,
            'official_whatsapp' => $this->official_whatsapp,
            'official_email' => $this->official_email,
            'social' => [
                'facebook' => $this->facebook_url,
                'youtube' => $this->youtube_url,
                'instagram' => $this->instagram_url,
                'tiktok' => $this->tiktok_url,
                'website' => $this->website_url,
            ],
            'facebook_url' => $this->facebook_url,
            'youtube_url' => $this->youtube_url,
            'instagram_url' => $this->instagram_url,
            'tiktok_url' => $this->tiktok_url,
            'website_url' => $this->website_url,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'main_service_day' => $this->main_service_day,
            'main_service_time' => $this->main_service_time,
            'service_times' => $this->service_times,
            'description' => $this->description,
            'status' => $this->status,
            'image_media_id' => $this->image_media_id,
            'image' => MediaResource::make($this->whenLoaded('image')),
            'donation_url' => $this->donation_url,
            'leaders' => ChurchLeaderResource::collection($this->whenLoaded('leaders')),
            'district' => DistrictResource::make($this->whenLoaded('district')),
        ];
    }
}
