<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $period = $request->validate([
            'from' => ['required_with:to', 'date_format:Y-m-d'],
            'to' => ['required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $church = $this->referenceChurch($request);
        $past = strtolower($request->string('status')->toString()) === 'past';

        $events = Event::query()
            ->published()
            ->with(self::PUBLIC_CONTENT_RELATIONS)
            ->withCount('registrations as registration_count')
            ->when($church, fn ($q) => $q->relevantTo($church))
            ->when(isset($period['from'], $period['to']), fn ($q) => $q
                ->where('end_at', '>=', $period['from'].' 00:00:00')
                ->where('start_at', '<', CarbonImmutable::parse($period['to'])->addDay()->startOfDay()))
            ->search($request->string('search')->toString())
            ->timeStatus($request->string('status')->toString())
            ->when($request->filled('scope'), fn ($q) => $q->where('scope_type', strtoupper($request->string('scope')->toString())))
            ->when($request->filled('district_id'), fn ($q) => $q->where('district_id', $request->string('district_id')->toString()))
            ->when($request->filled('church_id'), fn ($q) => $q->where('church_id', $request->string('church_id')->toString()))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->string('category_id')->toString()))
            // Les événements passés se lisent du plus récent au plus ancien.
            ->orderBy('start_at', $past ? 'desc' : 'asc')
            ->paginate($this->perPage($request));

        return ApiResponse::paginated($events, EventResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        $event = Event::query()->published()->with(self::PUBLIC_CONTENT_RELATIONS)->withCount('registrations as registration_count')->identifiedBy($slug)->first();

        if (! $event) {
            return ApiResponse::error('EVENT_NOT_FOUND', 'Événement introuvable', 404);
        }

        return ApiResponse::ok(EventResource::make($event));
    }
}
