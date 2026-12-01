<?php

namespace App\Console\Commands;

use App\Models\CourseDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneCourseDocuments extends Command
{
    protected $signature = 'courses:prune-documents {--dry-run : List files eligible for removal}';

    protected $description = 'Remove unreferenced course PDFs older than 24 hours';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subDay()->timestamp;
        $failed = false;
        foreach ($disk->files('course-pdfs') as $path) {
            if (! preg_match('~^course-pdfs/[a-f0-9-]{36}\.pdf$~D', $path)
                || $disk->lastModified($path) >= $cutoff
                || CourseDocument::query()->where('path', $path)->exists()) {
                continue;
            }

            if ($this->option('dry-run')) {
                $this->line($path);
            } elseif (! $disk->delete($path)) {
                $failed = true;
                $this->error('Impossible de supprimer '.$path);
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
