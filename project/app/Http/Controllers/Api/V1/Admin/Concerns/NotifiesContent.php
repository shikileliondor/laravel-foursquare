<?php

namespace App\Http\Controllers\Api\V1\Admin\Concerns;

use App\Models\Event;
use App\Models\News;
use App\Models\Poll;
use App\Models\PushNotification;
use App\Services\ContentPushPublisher;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Bouton « Notifier » du panel : annonce une actualité, un événement ou un
 * sondage aux téléphones de son public.
 */
trait NotifiesContent
{
    /**
     * Envoie la notification du contenu. Renvoie la réponse d'erreur à
     * transmettre, ou null si l'envoi a été lancé.
     */
    protected function sendContentNotification(News|Event|Poll $content, ContentPushPublisher $publisher): ?JsonResponse
    {
        Gate::authorize('update', $content);
        Gate::authorize('create', [PushNotification::class, $publisher->audience($content)]);

        if (! $publisher->isLive($content)) {
            return ApiResponse::error('CONTENT_NOT_LIVE', match (true) {
                $content instanceof News => 'Cette actualité n’est pas en ligne : publiez-la, ou attendez sa date de publication, avant de prévenir les téléphones.',
                $content instanceof Event => 'Cet événement n’est pas publié ou il est terminé.',
                default => 'Ce sondage n’est pas ouvert aux votes : publiez-le, ou attendez son ouverture.',
            }, 422);
        }

        if ($publisher->alreadySent($content) || ! $publisher->publish($content)) {
            return ApiResponse::error(
                'NOTIFICATION_NOT_SENDABLE',
                'La notification de ce contenu est déjà envoyée ou en cours d’envoi.',
                409,
            );
        }

        return null;
    }
}
