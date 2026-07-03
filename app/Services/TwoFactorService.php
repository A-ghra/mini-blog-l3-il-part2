<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\AutomatedNotificationMail;
use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class TwoFactorService
{
  public const OTP_EXPIRY_MINUTES = 5;

  public const RESEND_COOLDOWN_SECONDS = 60;

  public const MAX_VERIFY_ATTEMPTS = 5;

  public const LOCKOUT_MINUTES = 15;

  public function __construct(private SafeMailService $mailService) {}

  public function generate(User $user, string $type = 'login_2fa'): string
  {
    Otp::where('user_id', $user->id)
      ->where('type', $type)
      ->whereNull('used_at')
      ->update(['used_at' => now()]);

    $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    Otp::create([
      'user_id' => $user->id,
      'code' => Hash::make($plainCode),
      'type' => $type,
      'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
    ]);

    $this->mailService->dispatch(new OtpMail($user, $plainCode), $user->email);

    Cache::put($this->resendCacheKey($user->id, $type), now()->timestamp, self::RESEND_COOLDOWN_SECONDS);

    Log::info('OTP généré et mis en file d\'attente.', [
      'user_id' => $user->id,
      'type' => $type,
    ]);

    return $plainCode;
  }

  public function verify(User $user, string $code, string $type = 'login_2fa'): bool
  {
    $rateLimitKey = $this->verifyRateLimitKey($user->id, $type);

    if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_VERIFY_ATTEMPTS)) {
      Log::warning('Trop de tentatives OTP.', ['user_id' => $user->id, 'type' => $type]);

      return false;
    }

    $otp = Otp::where('user_id', $user->id)
      ->where('type', $type)
      ->whereNull('used_at')
      ->where('expires_at', '>', now())
      ->latest()
      ->get()
      ->first(fn (Otp $otp) => Hash::check($code, $otp->code));

    if (! $otp) {
      RateLimiter::hit($rateLimitKey, self::LOCKOUT_MINUTES * 60);

      if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_VERIFY_ATTEMPTS)) {
        $this->notifyAdminsOfLockout($user);
      }

      Log::warning('Échec vérification OTP.', ['user_id' => $user->id, 'type' => $type]);

      return false;
    }

    $otp->update(['used_at' => now()]);
    RateLimiter::clear($rateLimitKey);

    Log::info('OTP vérifié avec succès.', ['user_id' => $user->id, 'type' => $type]);

    return true;
  }

  public function canResend(int $userId, string $type = 'login_2fa'): bool
  {
    return ! Cache::has($this->resendCacheKey($userId, $type));
  }

  public function resendCooldownRemaining(int $userId, string $type = 'login_2fa'): int
  {
    $sentAt = Cache::get($this->resendCacheKey($userId, $type));

    if (! $sentAt) {
      return 0;
    }

    return max(0, self::RESEND_COOLDOWN_SECONDS - (now()->timestamp - (int) $sentAt));
  }

  public function resend(User $user, string $type = 'login_2fa'): array
  {
    if (! $this->canResend($user->id, $type)) {
      return [
        'success' => false,
        'message' => 'Veuillez patienter avant de renvoyer un nouveau code.',
        'retry_after' => self::RESEND_COOLDOWN_SECONDS,
      ];
    }

    $this->generate($user, $type);

    return [
      'success' => true,
      'message' => 'Un nouveau code a été envoyé par email.',
      'retry_after' => self::RESEND_COOLDOWN_SECONDS,
    ];
  }

  public function createApiChallenge(User $user): string
  {
    $token = Str::random(64);

    Cache::put($this->apiChallengeKey($token), [
      'user_id' => $user->id,
      'created_at' => now()->toIso8601String(),
    ], now()->addMinutes(10));

    $this->generate($user);

    return $token;
  }

  public function resolveApiChallenge(string $token): ?User
  {
    $payload = Cache::get($this->apiChallengeKey($token));

    if (! $payload || empty($payload['user_id'])) {
      return null;
    }

    return User::find($payload['user_id']);
  }

  public function clearApiChallenge(string $token): void
  {
    Cache::forget($this->apiChallengeKey($token));
  }

  public function isLockedOut(int $userId, string $type = 'login_2fa'): bool
  {
    return RateLimiter::tooManyAttempts($this->verifyRateLimitKey($userId, $type), self::MAX_VERIFY_ATTEMPTS);
  }

  public function lockoutSecondsRemaining(int $userId, string $type = 'login_2fa'): int
  {
    return RateLimiter::availableIn($this->verifyRateLimitKey($userId, $type));
  }

  private function resendCacheKey(int $userId, string $type): string
  {
    return "otp_resend:{$userId}:{$type}";
  }

  private function verifyRateLimitKey(int $userId, string $type): string
  {
    return "otp_verify:{$userId}:{$type}";
  }

  private function apiChallengeKey(string $token): string
  {
    return "api_2fa:{$token}";
  }

  private function notifyAdminsOfLockout(User $user): void
  {
    $admins = User::where('role', UserRole::Admin)->get();

    foreach ($admins as $admin) {
      try {
        $this->mailService->dispatch(
          new AutomatedNotificationMail($admin, 'security_alert', [
            'title' => 'Alerte sécurité — 2FA',
            'message' => "L'utilisateur {$user->email} a dépassé le nombre maximal de tentatives OTP.",
            'user_email' => $user->email,
          ]),
          $admin->email
        );
      } catch (\Throwable $exception) {
        Log::error('Notification admin 2FA échouée.', ['error' => $exception->getMessage()]);
      }
    }
  }
}
