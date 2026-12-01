<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\EventRegistrationResource;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\PublicCache;
use App\Support\Sql;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Inscriptions aux événements : consultation, export et suppression,
 * limitées aux événements que l'administrateur gère.
 */
class RegistrationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', EventRegistration::class);

        $registrations = $this->filtered($request)
            ->with(['event:id,title', 'church:id,name'])
            ->latest()
            ->paginate($this->perPage($request));

        return ApiResponse::paginated($registrations, EventRegistrationResource::class);
    }

    /**
     * CSV (séparateur `;`, UTF-8 avec BOM) lisible directement dans Excel.
     */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('exportAny', EventRegistration::class);

        $query = $this->filtered($request, export: true)->with(['event:id,title', 'church:id,name'])->oldest();

        AuditLog::record('registrations.exported', null, ['event_id' => $request->filled('event_id') ? $request->string('event_id')->toString() : null]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Événement', 'Nom et prénoms', 'Téléphone', 'E-mail', 'Église', 'Inscrit le', 'Réponses personnalisées'], ';', '"', '');

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    $cells = [
                        $row->event?->title,
                        $row->full_name,
                        $row->phone,
                        $row->email,
                        $row->church->name ?? $row->church_name,
                        $row->created_at?->format('d/m/Y H:i'),
                        $row->answers ? 'Réponses : '.collect($row->answers)->map(fn (array $answer) => $answer['label'].' : '.(is_bool($answer['value']) ? ($answer['value'] ? 'Oui' : 'Non') : $answer['value']))->implode("\n") : '',
                    ];
                    fputcsv($out, array_map(self::csvCell(...), $cells), ';', '"', '');
                }
            });

            fclose($out);
        }, 'inscriptions-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function csvCell(?string $value): string
    {
        $value ??= '';

        return preg_match('/^(?:[\\x00-\\x20]*[=+@-]|[\\t\\r\\n])/', $value) === 1 ? "'".$value : $value;
    }

    public function destroy(string $id): JsonResponse
    {
        $registration = EventRegistration::with('event')->findOrFail($id);

        Gate::authorize('delete', $registration);

        $registration->delete();
        PublicCache::bump();

        AuditLog::record('deleted', $registration);

        return ApiResponse::ok(['deleted' => true]);
    }

    /**
     * @return Builder<EventRegistration>
     */
    private function filtered(Request $request, bool $export = false): Builder
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate(['event_id' => ['sometimes', 'uuid'], 'search' => ['nullable', 'string', 'max:255']]);
        $events = Event::query()->manageableBy($user)->select('events.id');

        if (isset($filters['event_id'])) {
            $event = Event::query()->with('church')->find($filters['event_id']);
            if ($event instanceof Event) {
                Gate::authorize($export ? 'exportForEvent' : 'viewForEvent', [EventRegistration::class, $event]);
            }
            $events->whereKey($filters['event_id']);
        }

        if (! $user->can_view_registrations || ($export && ! $user->can_export_registrations)) {
            $events->unrestrictedRegistrations();
        }

        return EventRegistration::query()
            ->whereIn('event_id', $events)
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->string('search')->toString().'%';
                $q->where(fn ($inner) => $inner->where('full_name', Sql::like(), $like)->orWhere('phone', Sql::like(), $like));
            });
    }
}
