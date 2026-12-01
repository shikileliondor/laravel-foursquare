<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Resources\CourseResource;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Event;
use App\Support\ApiResponse;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourseController extends CrudController
{
    protected string $model = Course::class;

    protected string $resource = CourseResource::class;

    protected array $searchable = ['title', 'trainer'];

    protected array $with = ['category', 'cover', 'documents', 'sessions.church'];

    /** @var list<string>|null */
    private ?array $eventIds = null;

    protected function rules(Request $request, ?Model $model = null): array
    {
        $present = $model ? 'sometimes' : 'required';

        return [
            'church_id' => $model ? ['sometimes', Rule::in([$model->getAttribute('church_id')])] : ['required', 'uuid', Rule::exists('churches', 'id')->where('slug', config('foursquare.revapp_pilot_church_slug'))],
            'category_id' => ['nullable', 'uuid', 'exists:course_categories,id'],
            'cover_media_id' => ['nullable', 'uuid', 'exists:media,id'],
            'title' => [$present, 'required', 'string', 'max:255'],
            'description' => [$present, 'required', 'string', 'max:10000'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'trainer' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:120'],
            'duration' => ['nullable', 'string', 'max:120'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'programme' => ['nullable', 'string', 'max:20000'],
            'status' => ['sometimes', Rule::in(Course::STATUSES)],
            'event_ids' => ['sometimes', 'array', 'list', 'max:50'],
            'event_ids.*' => ['required', 'uuid', 'lowercase', 'distinct'],
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $model = null): array
    {
        $this->eventIds = $data['event_ids'] ?? null;
        if ($this->eventIds !== null) {
            $valid = Event::query()->whereIn('id', $this->eventIds)->where('scope_type', 'CHURCH')
                ->where('church_id', $data['church_id'] ?? $model?->getAttribute('church_id'))
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            if (array_diff($this->eventIds, $valid) !== []) {
                throw ValidationException::withMessages(['event_ids' => 'Choisissez des événements de cette église.']);
            }
        }

        unset($data['event_ids']);

        return $data;
    }

    protected function saved(Model $item): void
    {
        if ($item instanceof Course && $this->eventIds !== null) {
            $item->sessions()->sync($this->eventIds);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $response = DB::transaction(fn () => parent::store($request), 3);
        PublicCache::bump();

        return $response;
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $response = DB::transaction(function () use ($request, $id): JsonResponse {
            Course::query()->whereKey($id)->lockForUpdate()->firstOrFail();

            return parent::update($request, $id);
        }, 3);
        PublicCache::bump();

        return $response;
    }

    public function destroy(string $id): JsonResponse
    {
        $paths = DB::transaction(function () use ($id) {
            $course = Course::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            Gate::authorize('delete', $course);
            $paths = $course->documents()->pluck('path')->all();
            $course->delete();
            AuditLog::record('deleted', $course);

            return $paths;
        });

        Storage::disk('local')->delete($paths);
        PublicCache::bump();

        return ApiResponse::ok(['deleted' => true]);
    }
}
