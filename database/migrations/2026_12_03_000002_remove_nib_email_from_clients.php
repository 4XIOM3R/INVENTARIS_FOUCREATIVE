<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus "Email Terdaftar NIB" setelah fitur Legalitas dihapus.
 * Isinya hilang permanen; down() hanya mengembalikan kolom kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('nib_email');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('nib_email')->nullable()->after('system_email');
        });
    }
};
