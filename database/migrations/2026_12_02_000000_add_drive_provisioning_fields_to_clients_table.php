<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('drive_access_email')->nullable();
            $table->string('drive_folder_id')->nullable();
            $table->text('drive_folder_url')->nullable();
            $table->string('drive_provisioning_status', 32)->nullable();
            $table->timestamp('drive_provisioned_at')->nullable();
            $table->string('drive_last_error_code', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'drive_access_email',
                'drive_folder_id',
                'drive_folder_url',
                'drive_provisioning_status',
                'drive_provisioned_at',
                'drive_last_error_code',
            ]);
        });
    }
};
