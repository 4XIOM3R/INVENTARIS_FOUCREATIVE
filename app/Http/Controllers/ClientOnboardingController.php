<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientOnboardingItem;
use App\Services\GoogleDriveFolderProvisioner;
use App\Services\GoogleDriveProvisioningException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ClientOnboardingController extends Controller
{
    private function client(Request $request): Client
    {
        $client = $request->attributes->get('onboarding_client');
        abort_unless($client instanceof Client, 404);

        return $client;
    }

    public function show(Request $request)
    {
        $client = $this->client($request)->load(['kblis', 'credentials']);
        $moduleProgress = $this->moduleProgress($client);
        $reviewNotes = $client->onboardingItems()
            ->where('item_name', 'like', 'Portal Modul % Review')
            ->get()
            ->mapWithKeys(function (ClientOnboardingItem $item) {
                preg_match('/\APortal Modul ([1-4]) Review\z/', $item->item_name, $matches);

                return isset($matches[1]) ? [(int) $matches[1] => $item] : [];
            });

        return view('onboarding.show', [
            'client' => $client,
            'moduleProgress' => $moduleProgress,
            'moduleSaved' => $this->moduleSaved($client),
            'progressPercent' => (int) round(count(array_filter($moduleProgress)) / 4 * 100),
            'reviewNotes' => $reviewNotes,
        ]);
    }

    public function autosave(Request $request, string $token, string $module)
    {
        $methods = [1 => 'profile', 2 => 'legal', 3 => 'contact', 4 => 'credentials'];
        $module = (int) $module;
        abort_unless(isset($methods[$module]), 404);

        $request->headers->set('Accept', 'application/json');

        return $this->{$methods[$module]}($request);
    }

    public function profile(Request $request)
    {
        $client = $this->client($request);
        $data = $request->validate([
            'company_name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'established_year' => 'nullable|string|max:20',
            'company_history' => 'nullable|string',
            'positioning_statement' => 'nullable|string',
            'target_market' => 'nullable|array',
            'target_market.*' => 'nullable|string|max:100',
            'target_market_custom' => 'nullable|array',
            'target_market_custom.*' => 'nullable|string|max:100',
        ]);

        $targetMarkets = array_merge($data['target_market'] ?? [], $data['target_market_custom'] ?? []);
        $targetMarkets = array_map(fn ($value) => is_string($value) ? trim($value) : '', $targetMarkets);
        $data['target_market'] = array_values(array_unique(array_filter($targetMarkets, fn ($value) => filled($value))));
        unset($data['target_market_custom']);

        $client->update($data);
        $this->mark($client, 'Profil Perusahaan');

        return $this->saved($request, 'Profil perusahaan tersimpan.', $client, 1);
    }

    public function legal(Request $request)
    {
        $client = $this->client($request);
        $data = $request->validate([
            'nib' => 'nullable|string|max:100',
            'nib_issued_date' => 'nullable|date',
            'nib_updated_date' => 'nullable|date',
            'investment_status' => 'nullable|string|max:100',
            'npwp' => 'nullable|string|max:100',
            'office_address' => 'nullable|string',
            'workshop_address' => 'nullable|string',
            'kblis_present' => 'nullable|boolean',
            'kblis' => 'nullable|array',
            'kblis.*' => 'array:kbli_code,title,license_status,location',
            'kblis.*.kbli_code' => 'nullable|string|max:20',
            'kblis.*.title' => 'nullable|string|max:255',
            'kblis.*.license_status' => 'nullable|string|max:150',
            'kblis.*.location' => 'nullable|string',
        ]);

        if ($request->boolean('kblis_present')) {
            foreach ($data['kblis'] ?? [] as $index => $row) {
                if (filled($row['kbli_code'] ?? null) !== filled($row['title'] ?? null)) {
                    throw ValidationException::withMessages([
                        "kblis.$index.kbli_code" => 'Isi kode dan nama KBLI, atau hapus baris tersebut.',
                    ]);
                }
            }

            DB::transaction(function () use ($client, $data): void {
                $client->kblis()->delete();

                foreach ($data['kblis'] ?? [] as $row) {
                    if (filled($row['kbli_code'] ?? null) && filled($row['title'] ?? null)) {
                        $client->kblis()->create($row);
                    }
                }
            });
        }

        unset($data['kblis'], $data['kblis_present']);
        $client->update($data);
        $this->mark($client, 'NIB / Nomor Izin Berusaha');

        return $this->saved($request, 'Legalitas tersimpan.', $client, 2);
    }

    public function contact(Request $request)
    {
        $client = $this->client($request);
        $data = $request->validate([
            'phone' => 'nullable|string|max:50',
            'wa_business_number' => 'nullable|string|max:50',
            'wa_active_7_days' => 'nullable|boolean',
            'system_email' => 'nullable|email|max:255',
            'nib_email' => 'nullable|email|max:255',
            'drive_access_email' => 'nullable|email|max:255',
            'corporate_emails' => 'nullable|array',
            'corporate_emails.*' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:255',
            'social_media' => 'nullable|array:instagram,linkedin,facebook',
            'social_media.*' => 'nullable|string|max:255',
        ]);
        $data['wa_active_7_days'] = $request->boolean('wa_active_7_days');
        if (array_key_exists('corporate_emails', $data)) {
            $data['corporate_emails'] = array_values(array_filter(
                $data['corporate_emails'],
                fn ($email) => filled($email),
            ));
        }
        if (array_key_exists('social_media', $data)) {
            $socialMedia = $client->social_media ?? [];
            foreach (['instagram', 'linkedin', 'facebook'] as $platform) {
                $value = $data['social_media'][$platform] ?? null;
                if (filled($value)) {
                    $socialMedia[$platform] = $value;
                } else {
                    unset($socialMedia[$platform]);
                }
            }
            $data['social_media'] = $socialMedia;
        }

        $client->update($data);
        $this->mark($client, 'Kontak & Aset Digital');

        return $this->saved($request, 'Kontak dan akun media sosial tersimpan.', $client, 3);
    }

    public function credentials(Request $request)
    {
        $client = $this->client($request);
        $data = $request->validate([
            'credentials' => 'nullable|array:system_email,facebook_fanpage,instagram,domain_panel',
            'credentials.*' => 'array:username_or_email,secret_value',
            'credentials.*.username_or_email' => 'nullable|string|max:255',
            'credentials.*.secret_value' => 'nullable|string|max:4096',
        ]);

        foreach ($data['credentials'] ?? [] as $platform => $row) {
            $existing = $client->credentials()->where('platform', $platform)->first();
            $updates = Arr::only($row, ['username_or_email', 'secret_value']);
            $updates = array_filter($updates, fn ($value) => filled($value));

            $hasCredentialData = collect($updates)->contains(fn ($value) => filled($value));
            if ($existing === null && ! $hasCredentialData) {
                continue;
            }

            $changed = $existing && collect($updates)->contains(
                fn ($value, $key) => $existing->{$key} !== $value,
            );
            $updates['verification_status'] = $existing === null || $changed
                ? 'MASIH PROSES'
                : $existing->verification_status;
            $client->credentials()->updateOrCreate(['platform' => $platform], $updates);
        }

        $this->mark($client, 'Kredensial Sistem');

        return $this->saved($request, 'Akun dan kredensial tersimpan.', $client, 4);
    }

    public function retryDriveFolder(Request $request)
    {
        $client = $this->client($request)->load(['kblis', 'credentials']);

        if (! $this->formsComplete($client)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Lengkapi Form 1–4 terlebih dahulu.'], 422);
            }

            return back()->withErrors(['drive' => 'Lengkapi Form 1–4 terlebih dahulu.']);
        }

        $status = $this->provisionDriveFolder($client);

        if ($request->expectsJson()) {
            return response()->json([
                'driveProvisioningStatus' => $status,
                'driveFolderUrl' => $client->fresh()->drive_folder_url,
            ]);
        }

        if ($status === 'ready') {
            return back()->with('success', 'Folder Google Drive siap digunakan.');
        }

        return back()->withErrors([
            'drive' => 'Folder Google Drive belum berhasil dibuat. Silakan coba kembali atau hubungi admin.',
        ]);
    }

    private function mark(Client $client, string $name): void
    {
        $item = $client->onboardingItems()->firstOrCreate(
            ['item_name' => $name],
            ['category' => 'asset'],
        );
        $item->update(['status' => 'SUDAH LENGKAP']);
    }

    private function saved(Request $request, string $message, Client $client, int $module)
    {
        $review = $client->onboardingItems()->where('item_name', 'Portal Modul '.$module.' Review')->first();
        if ($review && $review->status === 'BELUM DITERIMA') {
            $review->update([
                'status' => 'MASIH PROSES',
                'detail_notes' => 'Perubahan disimpan klien pada '.now()->format('d M Y H:i').'. Menunggu verifikasi admin.',
            ]);
        }

        if ($client->status === 'draft') {
            $client->update(['status' => 'in_progress']);
        }

        $client->load(['kblis', 'credentials']);
        $progress = $this->moduleProgress($client);
        $driveStatus = $client->drive_provisioning_status ?? 'incomplete';

        if ($this->formsComplete($client) && $client->drive_provisioning_status !== 'ready') {
            $driveStatus = $this->provisionDriveFolder($client);
            $client->refresh();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'module' => $module,
                'moduleProgress' => $progress,
                'moduleSaved' => $this->moduleSaved($client),
                'progress' => (int) round(count(array_filter($progress)) / 4 * 100),
                'driveProvisioningStatus' => $driveStatus,
                'driveFolderUrl' => $client->drive_folder_url,
            ]);
        }

        return back()->with('success', $message);
    }

    private function moduleProgress(Client $client): array
    {
        return $client->onboarding_module_progress;
    }

    private function moduleSaved(Client $client): array
    {
        return [
            1 => filled($client->brand_name) || filled($client->company_history),
            2 => filled($client->nib) || filled($client->npwp) || $client->kblis->isNotEmpty(),
            3 => filled($client->wa_business_number) || filled($client->system_email)
                || collect($client->social_media ?? [])->isNotEmpty(),
            4 => $client->credentials->isNotEmpty(),
        ];
    }

    private function formsComplete(Client $client): bool
    {
        return ! in_array(false, $this->moduleProgress($client), true);
    }

    private function provisionDriveFolder(Client $client): string
    {
        $client->refresh();

        if ($client->drive_provisioning_status === 'ready' && filled($client->drive_folder_url)) {
            return 'ready';
        }

        $stalePendingSince = now()->subMinutes(5);
        $claimed = Client::query()
            ->whereKey($client->getKey())
            ->where(function ($query) use ($stalePendingSince) {
                $query->whereNull('drive_provisioning_status')
                    ->orWhereNotIn('drive_provisioning_status', ['pending', 'ready'])
                    ->orWhere(function ($query) use ($stalePendingSince) {
                        $query->where('drive_provisioning_status', 'pending')
                            ->where('updated_at', '<', $stalePendingSince);
                    })
                    ->orWhere(function ($query) {
                        $query->where('drive_provisioning_status', 'ready')
                            ->where(function ($query) {
                                $query->whereNull('drive_folder_url')
                                    ->orWhere('drive_folder_url', '');
                            });
                    });
            })
            ->update([
                'drive_provisioning_status' => 'pending',
                'drive_last_error_code' => null,
                'updated_at' => now(),
            ]);

        if ($claimed === 0) {
            $client->refresh();

            return $client->drive_provisioning_status === 'ready' && filled($client->drive_folder_url)
                ? 'ready'
                : 'pending';
        }

        $client->refresh();

        try {
            $result = app(GoogleDriveFolderProvisioner::class)->provision($client);
        } catch (GoogleDriveProvisioningException $exception) {
            $client->forceFill([
                'drive_provisioning_status' => 'failed',
                'drive_last_error_code' => $exception->errorCode,
            ])->save();

            Log::warning('Google Drive folder provisioning failed.', [
                'client_id' => $client->id,
                'error_code' => $exception->errorCode,
            ]);

            return 'failed';
        }

        if (! $result['ok']) {
            $client->forceFill([
                'drive_folder_id' => $result['folder_id'] ?? $client->drive_folder_id,
                'drive_folder_url' => $result['folder_url'] ?? $client->drive_folder_url,
                'drive_provisioning_status' => 'failed',
                'drive_last_error_code' => $result['error_code'],
            ])->save();

            Log::warning('Google Drive folder provisioning failed.', [
                'client_id' => $client->id,
                'error_code' => $result['error_code'],
            ]);

            return 'failed';
        }

        $client->forceFill([
            'drive_folder_id' => $result['folder_id'],
            'drive_folder_url' => $result['folder_url'],
            'drive_provisioning_status' => 'ready',
            'drive_provisioned_at' => now(),
            'drive_last_error_code' => null,
        ])->save();

        return 'ready';
    }
}
