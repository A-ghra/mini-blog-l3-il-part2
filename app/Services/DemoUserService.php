<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Garantit la présence des comptes de démonstration (idempotent).
 * Évite l'échec de connexion après migrate / migrate:fresh sans seed.
 */
class DemoUserService
{
    /** @return array<int, array<string, mixed>> */
    public function demoAccounts(): array
    {
        return [
            [
                'email' => 'admin@exemple.com',
                'name' => 'Administrateur',
                'role' => UserRole::Admin,
                'phone' => '+243900000001',
            ],
            [
                'email' => 'gestionnaire@exemple.com',
                'name' => 'Gestionnaire',
                'role' => UserRole::Manager,
                'phone' => '+243900000002',
            ],
            [
                'email' => 'client@exemple.com',
                'name' => 'Client Demo',
                'role' => UserRole::Client,
                'phone' => '+243900000003',
                'license_number' => 'PERM-2024-001',
            ],
        ];
    }

    public function ensureDemoUsersExist(): bool
    {
        $createdOrUpdated = false;

        foreach ($this->demoAccounts() as $account) {
            $user = User::where('email', $account['email'])->first();
            $missing = ! $user;
            $needsPasswordReset = $user && ! Hash::check('password', $user->getAuthPassword());

            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'phone' => $account['phone'],
                    'city' => 'Kinshasa',
                    'license_number' => $account['license_number'] ?? null,
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'two_factor_enabled' => false,
                ]
            );

            if ($missing || $needsPasswordReset) {
                $createdOrUpdated = true;
            }
        }

        if ($createdOrUpdated) {
            Log::info('Comptes de démonstration synchronisés.', [
                'emails' => array_column($this->demoAccounts(), 'email'),
            ]);
        }

        return $createdOrUpdated;
    }

    public function demoUsersPresent(): bool
    {
        foreach ($this->demoAccounts() as $account) {
            $user = User::where('email', $account['email'])->first();

            if (! $user || ! Hash::check('password', $user->getAuthPassword())) {
                return false;
            }
        }

        return true;
    }
}
