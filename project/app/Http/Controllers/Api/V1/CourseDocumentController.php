<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\CourseResource;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseDocument;
use App\Support\ApiResponse;
use App\Support\PublicCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CourseDocumentController extends ApiController
{
    public function file(string $course, string $document): BinaryFileResponse
    {
        $item = CourseController::published()->findOrFail($course);
        $pdf = $item->documents()->where('is_published', true)->findOrFail($document);

        return $this->stream($pdf);
    }

    public function adminFile(string $course, string $document): BinaryFileResponse
    {
        $item = Course::query()->findOrFail($course);
        Gate::authorize('view', $item);

        return $this->stream($item->documents()->findOrFail($document));
    }

    public function store(Request $request, string $course): JsonResponse
    {
        $item = Course::query()->findOrFail($course);
        Gate::authorize('update', $item);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimetypes:application/pdf', 'extensions:pdf', 'max:15360'],
        ]);
        $file = $data['file'];
        $path = $file->storeAs('course-pdfs', Str::uuid().'.pdf', 'local');
        abort_if($path === false, 500);

        try {
            $document = DB::transaction(function () use ($course, $data, $file, $path): CourseDocument {
                $item = Course::query()->whereKey($course)->lockForUpdate()->firstOrFail();
                Gate::authorize('update', $item);
                $document = $item->documents()->create([
                    'title' => $data['title'], 'path' => $path, 'file_size' => $file->getSize(),
                ]);
                AuditLog::record('created', $document);

                return $document;
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return ApiResponse::ok(CourseResource::document($document, true), 201);
    }

    public function update(Request $request, string $course, string $document): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'display_order' => ['sometimes', 'integer', 'between:0,65535'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $pdf = DB::transaction(function () use ($course, $document, $data): CourseDocument {
            $item = Course::query()->whereKey($course)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $item);
            $pdf = $item->documents()->findOrFail($document);
            abort_if(($data['is_published'] ?? false) && ! Storage::disk('local')->exists($pdf->path), 409, 'Le fichier PDF est indisponible.');
            $pdf->update($data);
            AuditLog::record('updated', $pdf);

            return $pdf;
        }, 3);
        PublicCache::bump();

        return ApiResponse::ok(CourseResource::document($pdf, true));
    }

    public function destroy(string $course, string $document): JsonResponse
    {
        $path = DB::transaction(function () use ($course, $document): string {
            $item = Course::query()->whereKey($course)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $item);
            $pdf = $item->documents()->findOrFail($document);
            $pdf->delete();
            AuditLog::record('deleted', $pdf);

            return $pdf->path;
        }, 3);

        Storage::disk('local')->delete($path);
        PublicCache::bump();

        return ApiResponse::ok(['deleted' => true]);
    }

    private function stream(CourseDocument $pdf): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($pdf->path), 404);

        $filename = (Str::slug($pdf->title) ?: 'support-de-cours').'.pdf';

        return (new BinaryFileResponse($disk->path($pdf->path), headers: [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], public: false))->setContentDisposition('inline', $filename);
    }
}
