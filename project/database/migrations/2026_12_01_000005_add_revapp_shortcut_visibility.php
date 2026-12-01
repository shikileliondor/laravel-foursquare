<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('churches', function (Blueprint $table): void {
            $table->boolean('show_polls')->default(true);
            $table->boolean('show_courses')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('churches', fn (Blueprint $table) => $table->dropColumn(['show_polls', 'show_courses']));
    }
};
