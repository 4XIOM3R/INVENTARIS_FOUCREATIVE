<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus isian akun sosial (Instagram, LinkedIn, Facebook Fanpage) dari profil klien.
 * Login Instagram/Facebook di langkah "Akun & Password" (client_credentials) tidak terpengaruh.
 * Isinya hilang permanen; down() hanya mengembalikan kolom kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('social_media');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->json('social_media')->nullable()->after('website');
        });
    }
};
