<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photo du pasteur principal et pasteur adjoint (nom + photo) de chaque église.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('churches', function (Blueprint $table) {
            $table->foreignUuid('pastor_photo_media_id')->nullable()->after('pastor_name')
                ->constrained('media')->nullOnDelete();
            $table->string('assistant_pastor_name')->nullable()->after('pastor_photo_media_id');
            $table->foreignUuid('assistant_pastor_photo_media_id')->nullable()->after('assistant_pastor_name')
                ->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('churches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assistant_pastor_photo_media_id');
            $table->dropColumn('assistant_pastor_name');
            $table->dropConstrainedForeignId('pastor_photo_media_id');
        });
    }
};
