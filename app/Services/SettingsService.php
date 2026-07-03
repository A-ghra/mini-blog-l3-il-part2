<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const CACHE_KEY = 'app_settings';

    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, function () {
            return Setting::orderBy('group')->orderBy('key')->get()->groupBy('group')->toArray();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }

    public function setMany(array $settings): void
    {
        foreach ($settings as $key => $value) {
            $existing = Setting::where('key', $key)->first();
            Setting::set(
                $key,
                $value,
                $existing?->group ?? 'general',
                $existing?->label,
                $existing?->type ?? 'string'
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    public function seedDefaults(): void
    {
        $defaults = [
            ['key' => 'app_currency', 'value' => 'CDF', 'group' => 'general', 'label' => 'Devise', 'type' => 'string'],
            ['key' => 'mail_from_name', 'value' => config('app.name'), 'group' => 'email', 'label' => 'Nom expéditeur email', 'type' => 'string'],
            ['key' => 'mail_from_address', 'value' => config('mail.from.address'), 'group' => 'email', 'label' => 'Email expéditeur', 'type' => 'string'],
            ['key' => 'labpay_enabled', 'value' => '1', 'group' => 'payment', 'label' => 'LabPay activé', 'type' => 'boolean'],
            ['key' => 'notifications_enabled', 'value' => '1', 'group' => 'modules', 'label' => 'Notifications activées', 'type' => 'boolean'],
            ['key' => 'contracts_enabled', 'value' => '1', 'group' => 'modules', 'label' => 'Contrats activés', 'type' => 'boolean'],
        ];

        foreach ($defaults as $item) {
            Setting::firstOrCreate(['key' => $item['key']], $item);
        }

        Cache::forget(self::CACHE_KEY);
    }
}
