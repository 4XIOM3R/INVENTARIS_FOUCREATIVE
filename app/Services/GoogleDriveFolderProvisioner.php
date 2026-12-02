<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleDriveFolderProvisioner
{
    public function provision(Client $client): array
    {
        $url = config('services.google_apps_script.url');
        $secret = config('services.google_apps_script.secret');
        $urlParts = is_string($url) ? parse_url($url) : false;

        if (
            ! is_string($url)
            || filter_var($url, FILTER_VALIDATE_URL) === false
            || ! is_array($urlParts)
            || ($urlParts['scheme'] ?? null) !== 'https'
            || ($urlParts['host'] ?? null) !== 'script.google.com'
            || ! is_string($secret)
            || strlen($secret) < 32
        ) {
            throw new GoogleDriveProvisioningException('integration_not_configured');
        }

        if (! is_string($client->drive_access_email) || filter_var($client->drive_access_email, FILTER_VALIDATE_EMAIL) === false) {
            throw new GoogleDriveProvisioningException('invalid_drive_access_email');
        }

        $fields = [
            'action' => 'provision_folder',
            'timestamp' => (string) now()->timestamp,
            'nonce' => (string) Str::uuid(),
            'client_id' => (string) $client->id,
            'folder_name' => $this->folderName($client),
            'access_email' => $client->drive_access_email,
        ];
        $canonicalRequest = implode("\n", array_values($fields));
        $fields['signature'] = hash_hmac('sha256', $canonicalRequest, $secret);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($url, $fields);
        } catch (ConnectionException $exception) {
            throw new GoogleDriveProvisioningException('apps_script_unreachable', $exception);
        }

        if (! $response->successful()) {
            throw new GoogleDriveProvisioningException('apps_script_http_error');
        }

        $result = $response->json();
        if (! is_array($result) || ! array_key_exists('ok', $result)) {
            throw new GoogleDriveProvisioningException('invalid_apps_script_response');
        }

        $folderId = $this->validFolderId($result['folder_id'] ?? null);
        $folderUrl = $this->validFolderUrl($result['folder_url'] ?? null);

        if ($result['ok'] === true) {
            if ($folderId === null || $folderUrl === null) {
                throw new GoogleDriveProvisioningException('incomplete_apps_script_response');
            }

            return [
                'ok' => true,
                'folder_id' => $folderId,
                'folder_url' => $folderUrl,
                'error_code' => null,
            ];
        }

        $errorCode = $result['error_code'] ?? 'apps_script_failed';
        if (! is_string($errorCode) || preg_match('/\A[a-z0-9_]{1,100}\z/', $errorCode) !== 1) {
            $errorCode = 'apps_script_failed';
        }

        return [
            'ok' => false,
            'folder_id' => $folderId,
            'folder_url' => $folderUrl,
            'error_code' => $errorCode,
        ];
    }

    private function folderName(Client $client): string
    {
        $brand = substr(Str::slug($client->brand_name ?: $client->company_name), 0, 120);

        return 'FOUCreative Client '.$client->id.($brand !== '' ? ' - '.$brand : '');
    }

    private function validFolderId(mixed $value): ?string
    {
        return is_string($value) && preg_match('/\A[A-Za-z0-9_-]{10,200}\z/', $value) === 1
            ? $value
            : null;
    }

    private function validFolderUrl(mixed $value): ?string
    {
        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($value);

        return ($parts['scheme'] ?? null) === 'https' && ($parts['host'] ?? null) === 'drive.google.com'
            ? $value
            : null;
    }
}
