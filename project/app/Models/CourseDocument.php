<?php

namespace App\Models;

use App\Models\Concerns\RefreshesPublicCache;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CourseDocument extends Model
{
    use HasUuids, RefreshesPublicCache;

    protected $fillable = ['title', 'path', 'file_size', 'display_order', 'is_published'];

    protected $attributes = ['is_published' => false, 'display_order' => 0];

    protected $casts = ['is_published' => 'boolean', 'display_order' => 'integer', 'file_size' => 'integer'];
}
