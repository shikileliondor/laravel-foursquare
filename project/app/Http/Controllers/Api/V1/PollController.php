<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\PollResource;
use App\Models\Church;
use App\Models\Poll;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['for_church_id' => ['required', 'uuid'], 'state' => ['sometimes', 'in:active,closed']]);
        $church = Church::query()->active()->revappPilot()->whereKey($data['for_church_id'])->select('churches.id');

        $now = now();
        $polls = Poll::query()->whereIn('church_id', $church)
            ->when(($data['state'] ?? 'active') === 'closed',
                fn ($query) => $query->where('status', 'PUBLISHED')->where('opens_at', '<=', $now)->where('closes_at', '<=', $now),
                fn ($query) => $query->openAt($now))
            ->orderByDesc('opens_at')->paginate($this->perPage($request));

        return ApiResponse::paginated($polls, PollResource::class);
    }

    public function show(string $poll): JsonResponse
    {
        return ApiResponse::ok(PollResource::make($this->find($poll)));
    }

    public function results(string $poll): JsonResponse
    {
        $item = $this->find($poll);
        abort_unless($item->hasPublicResults(), 404);

        return ApiResponse::ok($item->results());
    }

    public function vote(Request $request, string $poll): JsonResponse
    {
        $data = $request->validate([
            'question_version' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'installation_id' => ['required', 'uuid'],
            'answers' => ['required', 'array', 'list', 'max:15'],
            'answers.*' => ['required', 'array', 'list', 'max:12'],
            'answers.*.*' => ['required', 'integer', 'min:0', 'max:11'],
        ]);

        return DB::transaction(function () use ($poll, $data): JsonResponse {
            $item = $this->find($poll, lock: true);
            if (! $item->isOpen()) {
                return ApiResponse::error('POLL_CLOSED', 'Ce sondage est clôturé.', 409);
            }

            if ($data['question_version'] !== $item->questionVersion()) {
                return ApiResponse::error('POLL_CHANGED', 'Les questions ont changé. Rechargez le sondage.', 409);
            }

            $hash = hash_hmac('sha256', $item->id.'|'.strtolower($data['installation_id']), config()->string('app.key'));
            if ($item->votes()->where('installation_hash', $hash)->exists()) {
                return ApiResponse::error('ALREADY_VOTED', 'Cette installation a déjà participé.', 409);
            }

            if (count($data['answers']) !== count($item->questions)) {
                throw ValidationException::withMessages(['answers' => 'Répondez à chaque question.']);
            }
            foreach ($data['answers'] as $index => $choices) {
                $question = $item->questions[$index];
                if (($question['type'] === 'single' && count($choices) !== 1)
                    || count($choices) !== count(array_unique($choices))
                    || max($choices) >= count($question['choices'])) {
                    throw ValidationException::withMessages(['answers.'.$index => 'Sélection de réponses invalide.']);
                }
            }

            $item->votes()->create(['installation_hash' => $hash, 'answers' => $data['answers']]);

            return ApiResponse::ok(['voted' => true], 201);
        }, 3);
    }

    private function find(string $id, bool $lock = false): Poll
    {
        return Poll::query()->where('status', 'PUBLISHED')->where('opens_at', '<=', now())
            ->whereIn('church_id', Church::query()->active()->revappPilot()->select('churches.id'))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($id);
    }
}
