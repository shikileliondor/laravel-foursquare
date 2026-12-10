<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\PublicNotificationResource;
use App\Models\PushNotification;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class NotificationController extends ApiController
{
    /**
     * Historique des notifications envoyées : nationales, plus celles du
     * district et de l'église de référence (`for_church_id`).
     *
     * Avec `ids`, l'application vérifie ses copies locales : seules celles
     * encore visibles reviennent, elle efface les autres (supprimées dans le
     * panel, contenu retiré, expirées).
     */
    public function index(Request $request): JsonResponse
    {
        $ids = $this->ids($request);

        $notifications = PushNotification::query()
            ->visibleInHistory()
            ->relevantTo($this->referenceChurch($request))
            ->when($ids !== null, fn ($q) => $q->whereKey($ids))
            ->with(['news:id,slug', 'event:id,slug,end_at', 'poll:id,closes_at'])
            ->orderByDesc('sent_at')
            // Toutes les copies vérifiées tiennent sur une seule page.
            ->paginate($ids !== null ? self::MAX_PER_PAGE : $this->perPage($request));

        return ApiResponse::paginated($notifications, PublicNotificationResource::class);
    }

    /**
     * Identifiants séparés par des virgules : `ids=uuid1,uuid2`.
     *
     * @return list<string>|null
     */
    private function ids(Request $request): ?array
    {
        $data = $request->validate(['ids' => ['sometimes', 'nullable', 'string']]);

        if (! array_key_exists('ids', $data)) {
            return null;
        }

        // `ids=` vide : aucune copie à vérifier, donc aucune à renvoyer.
        $ids = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $data['ids'])))));

        if (count($ids) > self::MAX_PER_PAGE) {
            throw ValidationException::withMessages([
                'ids' => 'Vérifiez au plus '.self::MAX_PER_PAGE.' notifications à la fois.',
            ]);
        }

        return $ids;
    }
}
