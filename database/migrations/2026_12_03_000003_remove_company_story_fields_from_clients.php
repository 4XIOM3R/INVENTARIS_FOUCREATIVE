<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus "Mulai Berdiri", "Sejarah Singkat Perusahaan", dan
 * "Kalimat Utama / Positioning" dari profil klien.
 * Isinya hilang permanen; down() hanya mengembalikan kolom kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['established_year', 'company_history', 'positioning_statement']);
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('established_year', 20)->nullable()->after('brand_name');
            $table->text('company_history')->nullable()->after('established_year');
            $table->text('positioning_statement')->nullable()->after('company_history');
        });
    }
};
