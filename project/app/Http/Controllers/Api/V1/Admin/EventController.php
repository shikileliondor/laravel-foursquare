<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\StoreEventRequest;
use App\Http\Requests\Api\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Models\AuditLog;
use App\Models\Event;
use App\Services\ContentPushPublisher;
use App\Support\ApiResponse;
use App\Support\Perimeter;
use App\Support\PublicCache;
use App\Support\RegistrationFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EventController extends ApiController
{
    /** @var list<string> */
    private const WITH = ['cover', 'category', 'district', 'church'];

    public function __construct(private readonly ContentPushPublisher $pushes) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Event::class);

        $events = Event::query()
            ->manageableBy($request->user())
            ->with(self::WITH)
            ->withCount('registrations')
            ->search($request->string('search')->toString())
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper($request->string('status')->toString())))
            ->when($request->filled('scope'), fn ($q) => $q->where('scope_type', strtoupper($request->string('scope')->toString())))
            ->when($request->filled('church_id'), fn ($q) => $q->where('church_id', $request->string('church_id')->toString()))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->string('category_id')->toString()))
            ->orderByDesc('start_at')
            ->paginate($this->perPage($request));

        return ApiResponse::paginated($events, EventResource::class);
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        $data = RegistrationFields::prepare($request->validated());

        Gate::authorize('create', [Event::class, $data]);

        $event = Event::create(Perimeter::onlyTargetOf($data['scope_type'], $data) + ['created_by' => $request->user()->id]);

        AuditLog::record('created', $event);
        $this->pushes->publishIfDue($event);

        return ApiResponse::ok(EventResource::make($event->fresh(self::WITH)), 201);
    }

    public function show(string $id): JsonResponse
    {
        $event = Event::with(self::WITH)->withCount('registrations')->findOrFail($id);

        Gate::authorize('view', $event);

        return ApiResponse::ok(EventResource::make($event));
    }

    public function update(UpdateEventRequest $request, string $id): JsonResponse
    {
        $data = RegistrationFields::prepare($request->validated());

        $response = DB::transaction(function () use ($id, $data): JsonResponse {
            $event = Event::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', [$event, $data]);

            if (isset($data['registration_capacity']) && $event->registrations()->count() > $data['registration_capacity']) {
                throw ValidationException::withMessages(['registration_capacity' => 'La capacité ne peut pas être inférieure au nombre d’inscriptions.']);
            }

            $event->fill(Perimeter::onlyTargetOf($data['scope_type'] ?? $event->scope_type, $data, $event));
            if ($event->isDirty(['scope_type', 'district_id', 'church_id'])
                && ($event->courses()->exists() || $event->registrations()->exists())) {
                throw ValidationException::withMessages(['scope_type' => 'Le périmètre ne peut plus changer tant que l’événement a des inscrits ou sert de session de formation.']);
            }
            $event->save();
            AuditLog::record('updated', $event);
            $event->load(self::WITH)->loadCount('registrations');

            return ApiResponse::ok(EventResource::make($event));
        }, 3);
        PublicCache::bump();

        $event = Event::query()->find($id);
        if ($event && $this->pushes->publishIfDue($event)) {
            $response = ApiResponse::ok(EventResource::make($event->fresh(self::WITH)?->loadCount('registrations')));
        }

        return $response;
    }

    public function destroy(string $id): JsonResponse
    {
        $response = DB::transaction(function () use ($id): JsonResponse {
            $event = Event::query()->with('church')->whereKey($id)->lockForUpdate()->firstOrFail();
            Gate::authorize('delete', $event);

            if ($event->courses()->exists()) {
                return ApiResponse::error('EVENT_USED_BY_COURSE', 'Détachez cette session de ses formations avant de la supprimer.', 409);
            }

            if ($event->requiresRegistrationPermission() && $event->registrations()->exists()) {
                return ApiResponse::error('EVENT_HAS_PRIVATE_REGISTRATIONS', 'Archivez cet événement pour conserver ses inscriptions.', 409);
            }

            $event->delete();
            AuditLog::record('deleted', $event);

            return ApiResponse::ok(['deleted' => true]);
        }, 3);

        if ($response->getStatusCode() === 200) {
            PublicCache::bump();
        }

        return $response;
    }
}
