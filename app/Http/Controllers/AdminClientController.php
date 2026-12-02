<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientCredential;
use App\Models\ClientKbli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminClientController extends Controller
{
    public function show(Client $client)
    {
        $client->load(['kblis', 'credentials', 'onboardingItems']);

        return view('admin.clients.show', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'established_year' => 'nullable|string|max:20',
            'company_history' => 'nullable|string',
            'positioning_statement' => 'nullable|string',
            'nib' => 'nullable|string|max:100',
            'nib_issued_date' => 'nullable|date',
            'nib_updated_date' => 'nullable|date',
            'investment_status' => 'nullable|string|max:100',
            'npwp' => 'nullable|string|max:100',
            'office_address' => 'nullable|string',
            'workshop_address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'wa_business_number' => 'nullable|string|max:50',
            'wa_active_7_days' => 'nullable|boolean',
            'system_email' => 'nullable|email|max:255',
            'nib_email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:255',
            'drive_access_email' => 'nullable|email|max:255',
            'target_market' => 'nullable|array',
            'target_market.*' => 'nullable|string|max:100',
            'target_market_custom' => 'nullable|array',
            'target_market_custom.*' => 'nullable|string|max:100',
            'social_media' => 'nullable|array:instagram,linkedin,facebook',
            'social_media.*' => 'nullable|string|max:255',
        ]);

        $data['wa_active_7_days'] = $request->boolean('wa_active_7_days');
        $targetMarkets = array_merge($data['target_market'] ?? [], $data['target_market_custom'] ?? []);
        $targetMarkets = array_map(fn ($value) => is_string($value) ? trim($value) : '', $targetMarkets);
        $data['target_market'] = array_values(array_unique(array_filter(
            $targetMarkets,
            fn ($value) => filled($value),
        )));
        unset($data['target_market_custom']);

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

        return back()->with('success', 'Profil klien berhasil diperbarui.');
    }

    public function destroy(Client $client)
    {
        DB::transaction(function () use ($client): void {
            foreach ($client->onboardingItems()->whereNotNull('file_path')->get() as $item) {
                Storage::disk('public')->delete($item->file_path);
            }

            $client->kblis()->delete();
            $client->credentials()->delete();
            $client->onboardingItems()->delete();
            $client->knowledgeBases()->delete();
            $client->technicalChecklists()->delete();
            $client->delete();
        });

        return redirect()->route('admin.dashboard')->with('success', 'Klien dan seluruh data terkait berhasil dihapus.');
    }

    public function updateStatus(Request $request, Client $client)
    {
        $data = $request->validate([
            'status' => 'required|in:draft,in_progress,ready_to_deploy,completed',
        ]);
        $client->update($data);

        return back()->with('success', 'Status proyek diperbarui.');
    }

    public function reviewModule(Request $request, Client $client, int $module)
    {
        abort_unless($module >= 1 && $module <= 4, 404);

        $data = $request->validate([
            'status' => 'required|in:SUDAH LENGKAP,MASIH PROSES,BELUM DITERIMA,MENYUSUL',
            'detail_notes' => 'nullable|string|max:5000',
        ]);
        if ($data['status'] === 'BELUM DITERIMA' && blank($data['detail_notes'] ?? null)) {
            return back()->withErrors([
                'detail_notes' => 'Tambahkan catatan agar klien tahu bagian yang perlu diperbaiki.',
            ]);
        }

        $client->onboardingItems()->updateOrCreate(
            ['item_name' => 'Portal Modul '.$module.' Review'],
            [
                'category' => 'asset',
                'status' => $data['status'],
                'detail_notes' => $data['detail_notes'] ?? null,
            ],
        );

        return back()->with('success', 'Status review modul diperbarui.');
    }

    public function credentialSecret(Client $client, ClientCredential $credential)
    {
        abort_unless(
            $credential->client_id === $client->id
                && in_array($credential->platform, Client::REQUIRED_CREDENTIAL_PLATFORMS, true),
            404,
        );

        return response()->json(
            ['secret_value' => $credential->secret_value],
            200,
            ['Cache-Control' => 'private, no-store, max-age=0', 'Pragma' => 'no-cache'],
        );
    }

    public function storeKbli(Request $request, Client $client)
    {
        $client->kblis()->create($request->validate([
            'kbli_code' => 'required|string|max:20',
            'title' => 'required|string|max:255',
            'license_status' => 'nullable|string|max:150',
            'location' => 'nullable|string',
        ]));

        return back()->with('success', 'Bidang usaha berhasil ditambahkan.');
    }

    public function updateKbli(Request $request, Client $client, ClientKbli $kbli)
    {
        abort_unless($kbli->client_id === $client->id, 404);
        $kbli->update($request->validate([
            'kbli_code' => 'required|string|max:20',
            'title' => 'required|string|max:255',
            'license_status' => 'nullable|string|max:150',
            'location' => 'nullable|string',
        ]));

        return back()->with('success', 'Bidang usaha berhasil diperbarui.');
    }

    public function destroyKbli(Client $client, ClientKbli $kbli)
    {
        abort_unless($kbli->client_id === $client->id, 404);
        $kbli->delete();

        return back()->with('success', 'Bidang usaha berhasil dihapus.');
    }

    public function storeCredential(Request $request, Client $client)
    {
        $data = $request->validate([
            'platform' => 'required|in:'.implode(',', Client::REQUIRED_CREDENTIAL_PLATFORMS),
            'username_or_email' => 'nullable|string|max:255',
            'secret_value' => 'nullable|string|max:4096',
            'verification_status' => 'required|in:SUDAH LENGKAP,MASIH PROSES,BELUM DITERIMA',
        ]);

        $client->credentials()->updateOrCreate(['platform' => $data['platform']], $data);

        return back()->with('success', 'Kredensial disimpan.');
    }

    public function updateCredential(Request $request, Client $client, ClientCredential $credential)
    {
        abort_unless(
            $credential->client_id === $client->id
                && in_array($credential->platform, Client::REQUIRED_CREDENTIAL_PLATFORMS, true),
            404,
        );

        $data = $request->validate([
            'username_or_email' => 'nullable|string|max:255',
            'secret_value' => 'nullable|string|max:4096',
            'verification_status' => 'required|in:SUDAH LENGKAP,MASIH PROSES,BELUM DITERIMA',
        ]);
        if (blank($data['secret_value'] ?? null)) {
            unset($data['secret_value']);
        }

        $credential->update($data);

        return back()->with('success', 'Kredensial diperbarui.');
    }

    public function destroyCredential(Client $client, ClientCredential $credential)
    {
        abort_unless(
            $credential->client_id === $client->id
                && in_array($credential->platform, Client::REQUIRED_CREDENTIAL_PLATFORMS, true),
            404,
        );
        $credential->delete();

        return back()->with('success', 'Kredensial berhasil dihapus.');
    }
}
