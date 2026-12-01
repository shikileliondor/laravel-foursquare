<?php

namespace App\Models;

use App\Models\Concerns\IsCategory;
use App\Models\Concerns\RefreshesPublicCache;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CourseCategory extends Model
{
    use HasUuids, IsCategory, RefreshesPublicCache;
}
