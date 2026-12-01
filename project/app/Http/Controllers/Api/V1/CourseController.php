<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\CourseResource;
use App\Models\Church;
use App\Models\Course;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['for_church_id' => ['required', 'uuid'], 'category_id' => ['sometimes', 'uuid']]);
        $courses = self::published()->where('church_id', $data['for_church_id'])
            ->when(isset($data['category_id']), fn ($query) => $query->where('category_id', $data['category_id']))
            ->with(['category', 'cover'])->orderBy('title')->paginate($this->perPage($request));

        return ApiResponse::paginated($courses, CourseResource::class);
    }

    public function show(string $course): JsonResponse
    {
        $item = self::published()->with([
            'category', 'cover', 'documents' => fn ($query) => $query->where('is_published', true),
            'sessions' => fn ($query) => $query->where('status', 'PUBLISHED')
                ->with(self::PUBLIC_CONTENT_RELATIONS),
        ])->findOrFail($course);

        return ApiResponse::ok(CourseResource::make($item));
    }

    /** @return Builder<Course> */
    public static function published(): Builder
    {
        return Course::query()->where('status', 'PUBLISHED')
            ->whereIn('church_id', Church::query()->active()->revappPilot()->select('churches.id'));
    }
}
