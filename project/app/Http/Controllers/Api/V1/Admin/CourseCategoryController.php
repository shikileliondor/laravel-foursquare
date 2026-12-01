<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\CourseCategory;

class CourseCategoryController extends CategoryController
{
    protected string $model = CourseCategory::class;
}
