<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class UploadFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_document_uploads_are_no_longer_accepted_by_the_portal(): void
    {
        $client = $this->makeClient();

        $this->post('/onboarding/'.$client->onboarding_token.'/assets', [
            'logo' => UploadedFile::fake()->create('brand.pdf', 16, 'application/pdf'),
        ])->assertNotFound();

        $this->postJson('/onboarding/'.$client->onboarding_token.'/autosave/6', [
            'logo' => UploadedFile::fake()->create('brand.pdf', 16, 'application/pdf'),
        ])->assertNotFound();
    }

    public function test_legacy_admin_file_upload_endpoints_are_no_longer_available(): void
    {
        $admin = User::factory()->create();
        $client = $this->makeClient();

        $this->actingAs($admin)
            ->post('/admin/clients/'.$client->id.'/items', [
                'item_name' => 'File baru',
                'file' => UploadedFile::fake()->create('brand.pdf', 16, 'application/pdf'),
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->put('/admin/clients/'.$client->id.'/items/1', [
                'status' => 'SUDAH LENGKAP',
                'file' => UploadedFile::fake()->create('brand.pdf', 16, 'application/pdf'),
            ])
            ->assertNotFound();
    }

    private function makeClient(): Client
    {
        return Client::create([
            'onboarding_token' => (string) Str::uuid(),
            'company_name' => 'Upload Test Company',
        ]);
    }
}
