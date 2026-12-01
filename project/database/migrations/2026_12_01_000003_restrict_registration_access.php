<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('can_view_registrations')->default(false);
            $table->boolean('can_export_registrations')->default(false);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('registration_access_restricted')->default(false);
        });

        DB::table('events')->where('scope_type', 'CHURCH')
            ->whereIn('church_id', DB::table('churches')->where('slug', config('foursquare.revapp_pilot_church_slug'))->select('id'))
            ->update(['registration_access_restricted' => true]);
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('registration_access_restricted'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['can_view_registrations', 'can_export_registrations']));
    }
};
