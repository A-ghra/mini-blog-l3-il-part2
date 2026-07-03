<?php

namespace App\Services;

use App\Models\Otp;
use App\Models\User;

/**
 * @deprecated Utiliser TwoFactorService directement.
 */
class OtpService
{
    public function __construct(private TwoFactorService $twoFactorService) {}

    public function generate(User $user, string $type = 'login_2fa'): Otp
    {
        $this->twoFactorService->generate($user, $type);

        return Otp::where('user_id', $user->id)
            ->where('type', $type)
            ->whereNull('used_at')
            ->latest()
            ->first();
    }

    public function verify(User $user, string $code, string $type = 'login_2fa'): bool
    {
        return $this->twoFactorService->verify($user, $code, $type);
    }
}
