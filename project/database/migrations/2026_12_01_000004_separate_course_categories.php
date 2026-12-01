<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('course_categories')->insertUsing(
            ['id', 'name', 'slug', 'display_order', 'is_active', 'created_at', 'updated_at'],
            DB::table('event_categories')->select('id', 'name', 'slug', 'display_order', 'is_active', 'created_at', 'updated_at')
                ->whereIn('id', DB::table('courses')->whereNotNull('category_id')->select('category_id')),
        );

        $this->pointCategoriesAt('course_categories');
    }

    public function down(): void
    {
        // Les nouvelles catégories de formation n'ont pas forcément d'équivalent côté événements.
        DB::table('courses')->whereNotIn('category_id', DB::table('event_categories')->select('id'))->update(['category_id' => null]);
        $this->pointCategoriesAt('event_categories');
        Schema::dropIfExists('course_categories');
    }

    private function pointCategoriesAt(string $tableName): void
    {
        Schema::table('courses', function (Blueprint $table) use ($tableName): void {
            $table->dropForeign(['category_id']);
            $table->foreign('category_id')->references('id')->on($tableName)->nullOnDelete();
        });
    }
};
