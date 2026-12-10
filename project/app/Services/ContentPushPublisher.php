<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\News;
use App\Models\PushNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prévient les fidèles quand une actualité ou un événement devient visible,
 * si la case « Prévenir les fidèles » est cochée. Un contenu ne part qu'une
 * fois : le modifier ensuite ne renvoie rien. L'audience suit sa portée.
 */
class ContentPushPublisher
{
    public function __construct(private readonly PushDelivery $delivery) {}

    public function publishIfDue(News|Event $item): ?PushNotification
    {
        $notification = DB::transaction(function () use ($item): ?PushNotification {
            $item = $item->newQuery()->whereKey($item->getKey())->lockForUpdate()->first();
            if (! ($item instanceof News || $item instanceof Event) || ! $this->isDue($item)) {
                return null;
            }

            $notification = PushNotification::create($this->message($item) + $this->audience($item) + [
                $item instanceof News ? 'news_id' : 'event_id' => $item->getKey(),
                'status' => 'PENDING',
                'created_by' => $item->created_by,
            ]);
            $item->forceFill(['notified_at' => now()])->save();
            AuditLog::record('queued', $notification);

            return $notification;
        });

        return $notification ? $this->delivery->send($notification) : null;
    }

    /**
     * Contenus en attente : actualités programmées arrivées à leur date, ou
     * envoi interrompu. Repris par foursquare:publish-content-notifications.
     *
     * @return list<News|Event>
     */
    public static function pending(): array
    {
        $now = now();

        $news = News::query()->where('notify_subscribers', true)->whereNull('notified_at')->where('status', 'PUBLISHED')
            ->whereNotNull('published_at')->where('published_at', '<=', $now)->get();
        $events = Event::query()->where('notify_subscribers', true)->whereNull('notified_at')->where('status', 'PUBLISHED')
            ->where('end_at', '>', $now)->get();

        return [...$news->all(), ...$events->all()];
    }

    private function isDue(News|Event $item): bool
    {
        if (! $item->notify_subscribers || $item->notified_at !== null || $item->status !== 'PUBLISHED') {
            return false;
        }

        return $item instanceof News
            ? $item->published_at === null || $item->published_at->lte(now())
            : $item->end_at->gt(now());
    }

    /**
     * @return array{audience: string, district_id: ?string, church_id: ?string}
     */
    private function audience(News|Event $item): array
    {
        return match ($item->scope_type) {
            'DISTRICT' => ['audience' => 'DISTRICT', 'district_id' => $item->district_id, 'church_id' => null],
            'CHURCH' => ['audience' => 'CHURCH', 'district_id' => null, 'church_id' => $item->church_id],
            default => ['audience' => 'ALL', 'district_id' => null, 'church_id' => null],
        };
    }

    /**
     * @return array{title: string, body: string, type: string}
     */
    private function message(News|Event $item): array
    {
        if ($item instanceof News) {
            $text = $item->excerpt ?: html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', (string) $item->content)), ENT_QUOTES | ENT_HTML5);

            return [
                'title' => Str::limit($item->title, 250),
                'body' => Str::limit(trim((string) preg_replace('/\s+/u', ' ', $text)), 150) ?: 'Nouvelle actualité',
                'type' => 'NEWS',
            ];
        }

        $place = implode(', ', array_filter([$item->venue_name, $item->commune]));
        $when = 'Le '.$item->start_at->setTimezone('Africa/Abidjan')->settings(['locale' => 'fr'])->isoFormat('D MMM YYYY [à] H[h]mm');

        return [
            'title' => Str::limit($item->title, 250),
            'body' => $place !== '' ? $when.' · '.$place : $when,
            'type' => 'EVENT',
        ];
    }
}
