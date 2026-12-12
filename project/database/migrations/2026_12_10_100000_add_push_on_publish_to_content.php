<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Actualités, événements et sondages peuvent prévenir les téléphones dès
 * leur mise en ligne. Les contenus existants ne partent pas : défaut false.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table): void {
            $table->boolean('push_on_publish')->default(false);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('push_on_publish')->default(false);
        });

        Schema::table('polls', function (Blueprint $table): void {
            $table->boolean('push_on_publish')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table): void {
            $table->dropColumn('push_on_publish');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('push_on_publish');
        });

        Schema::table('polls', function (Blueprint $table): void {
            $table->dropColumn('push_on_publish');
        });
    }
};
