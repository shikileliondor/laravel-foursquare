<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->json('registration_fields')->nullable();
            $table->dateTime('registration_deadline')->nullable();
            $table->unsignedInteger('registration_capacity')->nullable();
            $table->string('registration_confirmation', 500)->nullable();
        });

        Schema::table('event_registrations', function (Blueprint $table): void {
            $table->json('answers')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_registrations', fn (Blueprint $table) => $table->dropColumn('answers'));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn([
            'registration_fields', 'registration_deadline', 'registration_capacity', 'registration_confirmation',
        ]));
    }
};
