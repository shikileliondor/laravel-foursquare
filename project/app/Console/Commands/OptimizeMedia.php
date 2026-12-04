<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\MediaOptimizer;
use Illuminate\Console\Command;

/**
 * Rattrapage des images envoyées avant l'optimisation automatique.
 * Relançable sans risque : seules les images sans miniature sont traitées.
 */
class OptimizeMedia extends Command
{
    protected $signature = 'foursquare:optimize-media';

    protected $description = 'Réduit les images existantes et crée leurs miniatures';

    public function handle(MediaOptimizer $optimizer): int
    {
        $done = 0;
        $failed = 0;

        Media::query()->whereNull('thumb_path')->lazyById()->each(function (Media $media) use ($optimizer, &$done, &$failed): void {
            $optimizer->optimize($media) ? $done++ : $failed++;
        });

        $this->info("Images optimisées : {$done}. Échecs : {$failed}.");

        return self::SUCCESS;
    }
}
