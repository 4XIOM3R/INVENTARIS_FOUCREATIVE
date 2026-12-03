<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus fitur Legalitas (Form 2): NIB, NPWP, alamat, status usaha, dan KBLI.
 * Form klien menjadi 3 langkah, sehingga catatan review modul 3 dan 4
 * dipindahkan ke nomor 2 dan 3.
 *
 * Data legalitas yang sudah tersimpan dihapus permanen; down() hanya
 * mengembalikan struktur kolom/tabel, bukan isinya.
 */
return new class extends Migration
{
    private const LEGAL_COLUMNS = [
        'nib',
        'nib_issued_date',
        'nib_updated_date',
        'investment_status',
        'npwp',
        'office_address',
        'workshop_address',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('client_onboarding_items')
                ->whereIn('item_name', ['Portal Modul 2 Review', 'NIB / Nomor Izin Berusaha'])
                ->orWhere('category', 'legal')
                ->delete();
            DB::table('client_onboarding_items')
                ->where('item_name', 'Portal Modul 3 Review')
                ->update(['item_name' => 'Portal Modul 2 Review']);
            DB::table('client_onboarding_items')
                ->where('item_name', 'Portal Modul 4 Review')
                ->update(['item_name' => 'Portal Modul 3 Review']);
        });

        Schema::dropIfExists('client_kblis');

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(self::LEGAL_COLUMNS);
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('nib', 100)->nullable()->after('target_market');
            $table->date('nib_issued_date')->nullable()->after('nib');
            $table->date('nib_updated_date')->nullable()->after('nib_issued_date');
            $table->string('investment_status', 100)->nullable()->after('nib_updated_date');
            $table->string('npwp', 100)->nullable()->after('investment_status');
            $table->text('office_address')->nullable()->after('npwp');
            $table->text('workshop_address')->nullable()->after('office_address');
        });

        Schema::create('client_kblis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('kbli_code', 20);
            $table->string('title');
            $table->string('license_status', 150)->nullable();
            $table->text('location')->nullable();
            $table->timestamps();
        });

        DB::transaction(function (): void {
            DB::table('client_onboarding_items')
                ->where('item_name', 'Portal Modul 3 Review')
                ->update(['item_name' => 'Portal Modul 4 Review']);
            DB::table('client_onboarding_items')
                ->where('item_name', 'Portal Modul 2 Review')
                ->update(['item_name' => 'Portal Modul 3 Review']);
        });
    }
};
