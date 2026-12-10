<?php

namespace App\Console\Commands;

use App\Services\ContentPushPublisher;
use Illuminate\Console\Command;

/**
 * Envoie la notification des actualités programmées arrivées à leur date de
 * publication, et reprend un envoi qui n'a pas pu partir à l'enregistrement.
 */
class PublishContentNotifications extends Command
{
    protected $signature = 'foursquare:publish-content-notifications';

    protected $description = 'Envoie les notifications des actualités et événements devenus visibles';

    public function handle(ContentPushPublisher $publisher): int
    {
        $sent = 0;
        foreach (ContentPushPublisher::pending() as $item) {
            $sent += $publisher->publishIfDue($item) ? 1 : 0;
        }

        $this->info("Notifications envoyées : {$sent}.");

        return self::SUCCESS;
    }
}
