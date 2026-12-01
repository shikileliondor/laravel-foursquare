<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\RegisterToEventRequest;
use App\Models\Event;
use App\Support\ApiResponse;
use App\Support\PublicCache;
use App\Support\RegistrationFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class EventRegistrationController extends ApiController
{
    public function store(RegisterToEventRequest $request, string $event): JsonResponse
    {
        $data = $request->validated();
        $eventId = Event::query()->published()->identifiedBy($event)->value('id');
        if ($eventId === null) {
            return ApiResponse::error('EVENT_NOT_FOUND', 'Événement introuvable', 404);
        }

        // Résoudre le slug sans verrou puis verrouiller uniquement la ligne par clé primaire.
        $response = DB::transaction(function () use ($eventId, $data): JsonResponse {
            $model = Event::query()->whereKey($eventId)->published()->lockForUpdate()->first();

            if (! $model) {
                return ApiResponse::error('EVENT_NOT_FOUND', 'Événement introuvable', 404);
            }
            if (! $model->registrationOpen()) {
                return ApiResponse::error('REGISTRATION_CLOSED', 'Les inscriptions ne sont pas ouvertes pour cet événement.', 409);
            }
            if ($model->registrations()->where('phone', $data['phone'])->exists()) {
                return ApiResponse::error('ALREADY_REGISTERED', 'Ce numéro est déjà inscrit à cet événement.', 409);
            }
            if ($model->registration_capacity !== null && $model->registrations()->count() >= $model->registration_capacity) {
                return ApiResponse::error('EVENT_FULL', 'Toutes les places sont déjà prises.', 409);
            }

            $fields = $model->registration_fields ?? [];
            if (($fields !== [] || isset($data['registration_form_version']))
                && ($data['registration_form_version'] ?? null) !== RegistrationFields::version($fields)) {
                return ApiResponse::error('REGISTRATION_FORM_CHANGED', 'Rechargez le formulaire d’inscription.', 409);
            }

            $data['answers'] = RegistrationFields::validate($fields, $data['answers'] ?? []);
            unset($data['registration_form_version']);
            $model->registrations()->create($data);

            return ApiResponse::ok([
                'registered' => true,
                'event' => ['id' => $model->id, 'slug' => $model->slug, 'title' => $model->title],
                'message' => $model->registration_confirmation ?? 'Votre inscription a été enregistrée.',
            ], 201);
        }, 3);

        if ($response->getStatusCode() === 201) {
            PublicCache::bump();
        }

        return $response;
    }
}
