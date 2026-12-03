<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Form "Kontak & Akun Sosial" digabung ke form pertama (Profil).
 * Review modul 2 (kontak) digabung ke review modul 1, lalu review
 * modul 3 (akun & password) menjadi modul 2.
 */
return new class extends Migration
{
    /** Status yang paling butuh perhatian menang saat dua review digabung. */
    private const STATUS_PRIORITY = ['BELUM DITERIMA', 'MASIH PROSES', 'MENYUSUL', 'SUDAH LENGKAP'];

    public function up(): void
    {
        DB::transaction(function (): void {
            $contactReviews = DB::table('client_onboarding_items')
                ->where('item_name', 'Portal Modul 2 Review')
                ->get();

            foreach ($contactReviews as $contact) {
                $profile = DB::table('client_onboarding_items')
                    ->where('client_id', $contact->client_id)
                    ->where('item_name', 'Portal Modul 1 Review')
                    ->first();

                if ($profile === null) {
                    DB::table('client_onboarding_items')
                        ->where('id', $contact->id)
                        ->update(['item_name' => 'Portal Modul 1 Review']);

                    continue;
                }

                $notes = collect([$profile->detail_notes, $contact->detail_notes])
                    ->filter(fn ($note) => filled($note))
                    ->unique()
                    ->implode("\n\n");

                DB::table('client_onboarding_items')
                    ->where('id', $profile->id)
                    ->update([
                        'status' => $this->mostUrgent($profile->status, $contact->status),
                        'detail_notes' => $notes === '' ? null : $notes,
                        'updated_at' => now(),
                    ]);
                DB::table('client_onboarding_items')->where('id', $contact->id)->delete();
            }

            DB::table('client_onboarding_items')
                ->where('item_name', 'Portal Modul 3 Review')
                ->update(['item_name' => 'Portal Modul 2 Review']);
        });
    }

    public function down(): void
    {
        // Review gabungan tidak bisa dipisah lagi; nomor modul akun dikembalikan saja.
        DB::table('client_onboarding_items')
            ->where('item_name', 'Portal Modul 2 Review')
            ->update(['item_name' => 'Portal Modul 3 Review']);
    }

    private function mostUrgent(?string $a, ?string $b): string
    {
        foreach (self::STATUS_PRIORITY as $status) {
            if ($a === $status || $b === $status) {
                return $status;
            }
        }

        return $a ?? $b ?? 'MASIH PROSES';
    }
};
