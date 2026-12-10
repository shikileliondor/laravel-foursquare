<?php

namespace App\Services;

use App\Jobs\SendPushNotification;
use App\Models\PushNotification;
use Throwable;

/**
 * Envoie une notification déjà en attente (PENDING) : sans worker par défaut,
 * comme le bouton « Envoyer » du panel, ou via la file si FCM_QUEUE=true.
 */
class PushDelivery
{
    public function send(PushNotification $notification): PushNotification
    {
        try {
            if (config()->boolean('fcm.queue')) {
                SendPushNotification::dispatch($notification->id);
            } else {
                // L'envoi doit aller au bout même si la page du panel se ferme.
                if (function_exists('ignore_user_abort')) {
                    ignore_user_abort(true);
                }
                if (function_exists('set_time_limit')) {
                    @set_time_limit(300);
                }

                SendPushNotification::dispatchSync($notification->id);
            }
        } catch (Throwable $e) {
            report($e);
            $notification->update([
                'status' => 'FAILED',
                'last_error' => mb_substr($e->getMessage(), 0, 1000),
                'retry_count' => $notification->retry_count + 1,
            ]);
        }

        return $notification->fresh() ?? $notification;
    }
}
