<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('church_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('DRAFT');
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->boolean('results_published')->default(false);
            $table->json('questions');
            $table->timestamps();
            $table->index(['church_id', 'status', 'closes_at']);
        });

        Schema::create('poll_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('poll_id')->constrained()->cascadeOnDelete();
            $table->string('installation_hash', 64);
            $table->json('answers');
            $table->unique(['poll_id', 'installation_hash']);
        });

        Schema::create('courses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('church_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('event_categories')->nullOnDelete();
            $table->foreignUuid('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->text('objectives')->nullable();
            $table->string('trainer')->nullable();
            $table->string('level')->nullable();
            $table->string('duration')->nullable();
            $table->text('requirements')->nullable();
            $table->text('programme')->nullable();
            $table->string('status')->default('DRAFT');
            $table->timestamps();
            $table->index(['church_id', 'status']);
        });

        Schema::create('course_event', function (Blueprint $table): void {
            $table->foreignUuid('course_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->primary(['course_id', 'event_id']);
        });

        Schema::create('course_documents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('path');
            $table->unsignedInteger('file_size');
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_documents');
        Schema::dropIfExists('course_event');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('polls');
    }
};
