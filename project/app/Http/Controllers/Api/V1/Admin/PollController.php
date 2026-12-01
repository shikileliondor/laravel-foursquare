<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Resources\PollResource;
use App\Models\Poll;
use App\Support\ApiResponse;
use App\Support\PublicCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PollController extends CrudController
{
    protected string $model = Poll::class;

    protected string $resource = PollResource::class;

    protected array $searchable = ['title'];

    protected array $withCount = ['votes'];

    protected function rules(Request $request, ?Model $model = null): array
    {
        $present = $model ? 'sometimes' : 'required';

        return [
            'church_id' => $model ? ['sometimes', Rule::in([$model->getAttribute('church_id')])] : ['required', 'uuid', Rule::exists('churches', 'id')->where('slug', config('foursquare.revapp_pilot_church_slug'))],
            'title' => [$present, 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(Poll::STATUSES)],
            'opens_at' => [$present, 'required', 'date'],
            'closes_at' => [$present, 'required', 'date'],
            'results_published' => ['sometimes', 'boolean'],
            'questions' => [$present, 'required', 'array', 'list', 'max:15'],
            'questions.*' => ['required', 'array:label,type,choices'],
            'questions.*.label' => ['required', 'string', 'max:255'],
            'questions.*.type' => ['required', 'in:single,multiple'],
            'questions.*.choices' => ['required', 'array', 'list', 'min:2', 'max:12'],
            'questions.*.choices.*' => ['required', 'string', 'max:120'],
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $model = null): array
    {
        $poll = $model instanceof Poll ? $model : new Poll;
        $opens = $data['opens_at'] ?? $poll->opens_at;
        $closes = $data['closes_at'] ?? $poll->closes_at;
        if (CarbonImmutable::parse($closes) <= CarbonImmutable::parse($opens)) {
            throw ValidationException::withMessages(['closes_at' => 'La clôture doit suivre l’ouverture.']);
        }
        if (isset($data['questions'])) {
            foreach ($data['questions'] as $index => $question) {
                if (count($question['choices']) !== count(array_unique($question['choices']))) {
                    throw ValidationException::withMessages(['questions.'.$index.'.choices' => 'Les choix doivent être différents.']);
                }
            }
            if ($poll->exists && $poll->questions != $data['questions'] && $poll->votes()->exists()) {
                throw ValidationException::withMessages(['questions' => 'Les questions sont verrouillées après le premier vote.']);
            }
        }

        return $data;
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $response = DB::transaction(function () use ($request, $id): JsonResponse {
            Poll::query()->whereKey($id)->lockForUpdate()->firstOrFail();

            return parent::update($request, $id);
        }, 3);
        PublicCache::bump();

        return $response;
    }

    public function results(string $poll): JsonResponse
    {
        $item = Poll::query()->findOrFail($poll);
        Gate::authorize('view', $item);

        return ApiResponse::ok($item->results());
    }

    public function export(string $poll): StreamedResponse
    {
        $item = Poll::query()->findOrFail($poll);
        Gate::authorize('view', $item);
        $results = $item->results();

        return response()->streamDownload(function () use ($results): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Question', 'Choix', 'Votes', 'Pourcentage', 'Participants'], ';', '"', '');
            foreach ($results['questions'] as $index => $question) {
                foreach ($question['choices'] as $position => $choice) {
                    fputcsv($out, [($index + 1).'. '.$question['label'], ($position + 1).'. '.$choice['label'],
                        $choice['votes'], $choice['percentage'], $results['total']], ';', '"', '');
                }
            }
            fclose($out);
        }, 'sondage-'.$item->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
