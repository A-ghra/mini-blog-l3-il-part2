<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthLoginService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        private TwoFactorService $twoFactorService,
        private AuthLoginService $authLoginService
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.id')) {
            return redirect()->route('login');
        }

        $userId = $request->session()->get('login.id');
        $cooldown = $this->twoFactorService->resendCooldownRemaining($userId);
        $locked = $this->twoFactorService->isLockedOut($userId);
        $lockoutSeconds = $locked ? $this->twoFactorService->lockoutSecondsRemaining($userId) : 0;

        return view('auth.verify-otp', [
            'cooldown' => $cooldown,
            'locked' => $locked,
            'lockoutSeconds' => $lockoutSeconds,
            'expiryMinutes' => TwoFactorService::OTP_EXPIRY_MINUTES,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ], [
            'code.required' => 'Le code OTP est obligatoire.',
            'code.regex' => 'Le code doit contenir 6 chiffres.',
        ]);

        $userId = $request->session()->get('login.id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        if ($this->twoFactorService->isLockedOut($user->id)) {
            $seconds = $this->twoFactorService->lockoutSecondsRemaining($user->id);

            return back()->withErrors([
                'code' => "Trop de tentatives. Réessayez dans {$seconds} secondes.",
            ]);
        }

        if (! $this->twoFactorService->verify($user, $request->code)) {
            return back()->withErrors(['code' => 'Code invalide ou expiré.']);
        }

        $request->session()->forget('login.id');
        Auth::login($user);

        return $this->authLoginService->completeLogin($request, $user);
    }

    public function resend(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('login.id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);
        $result = $this->twoFactorService->resend($user);

        if (! $result['success']) {
            return back()->withErrors(['code' => $result['message']]);
        }

        return back()->with('status', $result['message']);
    }
}
