<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Events\UserRegistered;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use App\Services\SafeMailService;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private TwoFactorService $twoFactorService,
        private SafeMailService $mailService
    ) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', Str::lower($request->email))->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => ['Identifiants invalides.']]);
        }

        if (! $user->is_active) {
            return $this->error('Compte désactivé', 403);
        }

        if ($user->two_factor_enabled) {
            $challengeToken = $this->twoFactorService->createApiChallenge($user);

            return $this->success([
                'requires_2fa' => true,
                'challenge_token' => $challengeToken,
                'expires_in' => TwoFactorService::OTP_EXPIRY_MINUTES * 60,
            ], 'Code OTP envoyé par email.');
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->success(['user' => $user, 'token' => $token], 'Connexion réussie');
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_token' => 'required|string',
            'code' => 'required|string|size:6|regex:/^[0-9]{6}$/',
        ]);

        $user = $this->twoFactorService->resolveApiChallenge($request->challenge_token);

        if (! $user) {
            return $this->error('Session 2FA expirée. Reconnectez-vous.', 401);
        }

        if ($this->twoFactorService->isLockedOut($user->id)) {
            return $this->error('Trop de tentatives. Réessayez plus tard.', 429);
        }

        if (! $this->twoFactorService->verify($user, $request->code)) {
            return $this->error('Code invalide ou expiré.', 422, ['code' => ['Code invalide ou expiré.']]);
        }

        $this->twoFactorService->clearApiChallenge($request->challenge_token);
        $token = $user->createToken('api-token')->plainTextToken;

        return $this->success(['user' => $user, 'token' => $token], 'Connexion réussie');
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $request->validate(['challenge_token' => 'required|string']);

        $user = $this->twoFactorService->resolveApiChallenge($request->challenge_token);

        if (! $user) {
            return $this->error('Session 2FA expirée. Reconnectez-vous.', 401);
        }

        $result = $this->twoFactorService->resend($user);

        if (! $result['success']) {
            return $this->error($result['message'], 429, [
                'retry_after' => $result['retry_after'],
            ]);
        }

        return $this->success([
            'retry_after' => $result['retry_after'],
        ], $result['message']);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:100',
        ], [
            'email.unique' => 'Cet email est déjà utilisé.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'city' => $validated['city'] ?? null,
            'role' => UserRole::Client,
            'is_active' => true,
        ]);

        $this->mailService->dispatch(new VerifyEmailMail($user), $user->email);
        UserRegistered::dispatch($user)->afterResponse();

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->success([
            'user' => $user,
            'token' => $token,
            'email_verified' => false,
        ], 'Inscription réussie. Vérifiez votre email pour accéder à toutes les fonctionnalités.', 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Déconnexion réussie');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($request->user());
    }
}
