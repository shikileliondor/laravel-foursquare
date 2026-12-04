<?php

namespace App\Models;

use App\Models\Concerns\RefreshesPublicCache;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasUuids, RefreshesPublicCache;

    protected $table = 'media';

    protected $fillable = [
        'original_name', 'stored_name', 'path', 'thumb_path', 'mime_type', 'file_size', 'width', 'height', 'uploaded_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
    ];

    public function url(): string
    {
        return $this->fileUrl($this->path);
    }

    /**
     * Miniature WebP pour les listes ; l'original tant qu'elle n'existe pas.
     */
    public function thumbUrl(): string
    {
        return $this->thumb_path ? $this->fileUrl($this->thumb_path, thumb: true) : $this->url();
    }

    private function fileUrl(string $path, bool $thumb = false): string
    {
        $disk = config('media.disk', 'public');

        if (config('media.direct_urls') && $disk === 'public') {
            return Storage::disk($disk)->url($path);
        }

        try {
            return route('v1.media.file', array_filter(['media' => $this->id, 'variant' => $thumb ? 'thumb' : null]));
        } catch (UrlGenerationException) {
            return Storage::disk($disk)->url($path);
        }
    }
}
