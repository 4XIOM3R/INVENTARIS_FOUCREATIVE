<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientOnboardingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_portal_ends_at_account_credentials_and_sends_documents_to_drive(): void
    {
        $client = $this->makeClient();

        $this->get('/onboarding/'.$client->onboarding_token)
            ->assertOk()
            ->assertSee('Folder dokumen Google Drive')
            ->assertSee('drive_access_email')
            ->assertSee('spora_onboarding_step_'.$client->onboarding_token, false)
            ->assertDontSee('Pilih paket')
            ->assertDontSee('name="logo"')
            ->assertDontSee('PIC yang memegang OTP/HP')
            ->assertDontSee('final-onboarding-submit')
            ->assertDontSee('name="nib"', false)
            ->assertDontSee('KBLI')
            ->assertDontSee('social_media[', false);

        $this->postJson('/onboarding/'.$client->onboarding_token.'/legal', ['nib' => '1234567890123'])
            ->assertNotFound();
        $this->postJson('/onboarding/'.$client->onboarding_token.'/contact', ['phone' => '021123456'])
            ->assertNotFound();
        $this->postJson('/onboarding/'.$client->onboarding_token.'/autosave/3', [])
            ->assertNotFound();
    }

    public function test_completing_both_forms_provisions_a_private_drive_folder(): void
    {
        config([
            'services.google_apps_script.url' => 'https://script.google.com/macros/s/test/exec',
            'services.google_apps_script.secret' => 'test-integration-secret-at-least-32-characters',
        ]);
        Http::fake([
            '*' => Http::response([
                'ok' => true,
                'folder_id' => 'folder_abc123456789',
                'folder_url' => 'https://drive.google.com/drive/folders/folder_abc123456789',
            ]),
        ]);
        $client = $this->makeClient();
        $client->update([
            'corporate_emails' => ['legacy@example.com'],
        ]);

        $this->postJson('/onboarding/'.$client->onboarding_token.'/autosave/1', [
            'company_name' => 'Contoh Perusahaan',
        ])->assertOk()->assertJsonPath('driveProvisioningStatus', 'incomplete');

        $this->postJson('/onboarding/'.$client->onboarding_token.'/autosave/1', [
            'company_name' => 'Contoh Perusahaan',
            'wa_business_number' => '081234567890',
            'system_email' => 'client@example.com',
            'drive_access_email' => 'client.drive@example.com',
        ])->assertOk();

        $response = $this->postJson('/onboarding/'.$client->onboarding_token.'/autosave/2', [
            'credentials' => [
                'system_email' => ['username_or_email' => 'client@example.com', 'secret_value' => 'secret-one'],
                'facebook_fanpage' => ['username_or_email' => 'contoh', 'secret_value' => 'secret-two'],
                'instagram' => ['username_or_email' => 'contoh', 'secret_value' => 'secret-three'],
                'domain_panel' => ['username_or_email' => 'admin@example.com', 'secret_value' => 'secret-four'],
            ],
        ])->assertOk()->assertJsonPath('driveProvisioningStatus', 'ready');

        $client->refresh();
        $this->assertSame('ready', $client->drive_provisioning_status);
        $this->assertSame('client.drive@example.com', $client->drive_access_email);
        $this->assertSame('folder_abc123456789', $client->drive_folder_id);
        $this->assertSame('https://drive.google.com/drive/folders/folder_abc123456789', $client->drive_folder_url);
        $this->assertSame(['legacy@example.com'], $client->corporate_emails);
        $response->assertJsonPath('progress', 100);

        Http::assertSent(function (HttpRequest $request): bool {
            $fields = $request->data();
            $canonical = implode("\n", [
                $fields['action'],
                $fields['timestamp'],
                $fields['nonce'],
                $fields['client_id'],
                $fields['folder_name'],
                $fields['access_email'],
            ]);

            return $request->url() === 'https://script.google.com/macros/s/test/exec'
                && $fields['access_email'] === 'client.drive@example.com'
                && hash_hmac('sha256', $canonical, 'test-integration-secret-at-least-32-characters') === $fields['signature'];
        });
    }

    public function test_failed_drive_provisioning_can_be_retried_without_losing_form_data(): void
    {
        config([
            'services.google_apps_script.url' => 'https://script.google.com/macros/s/test/exec',
            'services.google_apps_script.secret' => 'test-integration-secret-at-least-32-characters',
        ]);
        Http::fake([
            '*' => Http::sequence()
                ->push([
                    'ok' => false,
                    'error_code' => 'drive_permission_failed',
                    'folder_id' => 'folder_abc123456789',
                    'folder_url' => 'https://drive.google.com/drive/folders/folder_abc123456789',
                ])
                ->push([
                    'ok' => true,
                    'folder_id' => 'folder_abc123456789',
                    'folder_url' => 'https://drive.google.com/drive/folders/folder_abc123456789',
                ]),
        ]);
        $client = $this->makeClient();
        $this->completeForms($client);

        $this->postJson('/onboarding/'.$client->onboarding_token.'/autosave/2', [
            'credentials' => [
                'system_email' => ['username_or_email' => 'client@example.com', 'secret_value' => 'secret-one'],
                'facebook_fanpage' => ['username_or_email' => 'contoh', 'secret_value' => 'secret-two'],
                'instagram' => ['username_or_email' => 'contoh', 'secret_value' => 'secret-three'],
                'domain_panel' => ['username_or_email' => 'admin@example.com', 'secret_value' => 'secret-four'],
            ],
        ])->assertOk()->assertJsonPath('driveProvisioningStatus', 'failed');

        $this->postJson('/onboarding/'.$client->onboarding_token.'/drive/retry')
            ->assertOk()
            ->assertJsonPath('driveProvisioningStatus', 'ready');

        $this->assertSame('ready', $client->fresh()->drive_provisioning_status);
        $this->assertSame('client@example.com', $client->fresh()->system_email);
        Http::assertSentCount(2);
    }

    public function test_drive_retry_does_not_duplicate_a_request_while_provisioning_is_pending(): void
    {
        Http::fake();
        $client = $this->makeCompletedClient('pending');

        $this->postJson('/onboarding/'.$client->onboarding_token.'/drive/retry')
            ->assertOk()
            ->assertJsonPath('driveProvisioningStatus', 'pending');

        Http::assertNothingSent();
    }

    public function test_stale_pending_drive_provisioning_can_be_retried(): void
    {
        config([
            'services.google_apps_script.url' => 'https://script.google.com/macros/s/test/exec',
            'services.google_apps_script.secret' => 'test-integration-secret-at-least-32-characters',
        ]);
        Http::fake([
            '*' => Http::response([
                'ok' => true,
                'folder_id' => 'folder_abc123456789',
                'folder_url' => 'https://drive.google.com/drive/folders/folder_abc123456789',
            ]),
        ]);
        $client = $this->makeCompletedClient('pending');
        DB::table('clients')
            ->where('id', $client->id)
            ->update(['updated_at' => now()->subMinutes(6)]);

        $this->postJson('/onboarding/'.$client->onboarding_token.'/drive/retry')
            ->assertOk()
            ->assertJsonPath('driveProvisioningStatus', 'ready');

        Http::assertSentCount(1);
    }

    public function test_admin_credential_secret_is_fetched_on_demand_and_never_embedded_in_the_page(): void
    {
        $admin = User::factory()->create();
        $client = $this->makeClient();
        $secret = 'client-secret-that-must-not-be-initially-rendered';
        $credential = $client->credentials()->create([
            'platform' => 'instagram',
            'username_or_email' => 'client',
            'secret_value' => $secret,
        ]);

        $this->actingAs($admin)
            ->get('/admin/clients/'.$client->id)
            ->assertOk()
            ->assertDontSee($secret)
            ->assertSee('Lihat password')
            ->assertSee('Profil & Kontak', false)
            ->assertSee('Review Form 1–2')
            ->assertDontSee('Materi & Tim')
            ->assertDontSee('Checklist Teknis');

        $this->actingAs($admin)
            ->get('/admin/clients/'.$client->id.'/credentials/'.$credential->id.'/secret')
            ->assertOk()
            ->assertJsonPath('secret_value', $secret)
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertHeader('Pragma', 'no-cache');

        $pdf = $this->actingAs($admin)
            ->get('/admin/clients/'.$client->id.'/export-pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringNotContainsString($secret, $pdf->getContent());
    }

    public function test_admin_dashboard_shows_form_progress_and_drive_provisioning_state(): void
    {
        $admin = User::factory()->create();
        $this->makeClient();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Form 1–2')
            ->assertSee('Google Drive')
            ->assertSee('Drive belum dibuat');
    }

    private function completeForms(Client $client): void
    {
        $this->postJson('/onboarding/'.$client->onboarding_token.'/autosave/1', [
            'company_name' => 'Contoh Perusahaan',
            'wa_business_number' => '081234567890',
            'system_email' => 'client@example.com',
            'drive_access_email' => 'client.drive@example.com',
        ])->assertOk();
    }

    private function makeCompletedClient(string $driveStatus): Client
    {
        $client = $this->makeClient();
        $client->forceFill([
            'wa_business_number' => '081234567890',
            'system_email' => 'client@example.com',
            'drive_access_email' => 'client.drive@example.com',
            'drive_provisioning_status' => $driveStatus,
        ])->save();

        foreach (Client::REQUIRED_CREDENTIAL_PLATFORMS as $platform) {
            $client->credentials()->create([
                'platform' => $platform,
                'username_or_email' => 'client@example.com',
                'secret_value' => 'credential-secret',
            ]);
        }

        return $client;
    }

    private function makeClient(): Client
    {
        return Client::create([
            'onboarding_token' => (string) Str::uuid(),
            'company_name' => 'Contoh Perusahaan',
        ]);
    }
}
