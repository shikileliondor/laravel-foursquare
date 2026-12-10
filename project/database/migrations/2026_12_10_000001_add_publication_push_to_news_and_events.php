<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Faux par défaut : les contenus déjà publiés ne partent pas au déploiement.
        Schema::table('news', function (Blueprint $table): void {
            $table->boolean('notify_subscribers')->default(false);
            $table->timestamp('notified_at')->nullable();
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('notify_subscribers')->default(false);
            $table->timestamp('notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('news', fn (Blueprint $table) => $table->dropColumn(['notify_subscribers', 'notified_at']));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['notify_subscribers', 'notified_at']));
    }
};
