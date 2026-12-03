<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    public const REQUIRED_CREDENTIAL_PLATFORMS = [
        'system_email',
        'facebook_fanpage',
        'instagram',
        'domain_panel',
    ];

    protected $fillable = [
        'onboarding_token', 'company_name', 'brand_name', 'target_market',
        'phone', 'wa_business_number', 'wa_active_7_days', 'system_email',
        'corporate_emails', 'website', 'drive_access_email', 'drive_folder_id',
        'drive_folder_url', 'drive_provisioning_status', 'drive_provisioned_at',
        'drive_last_error_code', 'status',
    ];

    protected function casts(): array
    {
        return [
            'target_market' => 'array',
            'corporate_emails' => 'array',
            'wa_active_7_days' => 'boolean',
            'drive_provisioned_at' => 'datetime',
        ];
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(ClientCredential::class);
    }

    public function onboardingItems(): HasMany
    {
        return $this->hasMany(ClientOnboardingItem::class);
    }

    public function knowledgeBases(): HasMany
    {
        return $this->hasMany(ClientKnowledgeBase::class);
    }

    public function technicalChecklists(): HasMany
    {
        return $this->hasMany(ClientTechnicalChecklist::class);
    }

    public function getOnboardingModuleProgressAttribute(): array
    {
        $credentials = $this->relationLoaded('credentials')
            ? $this->credentials
            : $this->credentials()->get();
        $credentialsByPlatform = $credentials->keyBy('platform');

        return [
            1 => filled($this->company_name)
                && filled($this->wa_business_number)
                && filled($this->system_email)
                && filled($this->drive_access_email),
            2 => collect(self::REQUIRED_CREDENTIAL_PLATFORMS)->every(
                fn ($platform) => filled($credentialsByPlatform->get($platform)?->username_or_email)
                    && filled($credentialsByPlatform->get($platform)?->secret_value),
            ),
        ];
    }

    public function getCompletionPercentageAttribute(): int
    {
        $progress = array_filter($this->onboarding_module_progress);

        return (int) round(count($progress) / count($this->onboarding_module_progress) * 100);
    }
}
