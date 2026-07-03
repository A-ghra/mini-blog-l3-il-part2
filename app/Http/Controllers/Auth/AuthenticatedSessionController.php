<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthLoginService;
use App\Services\DemoUserService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private TwoFactorService $twoFactorService,
        private AuthLoginService $authLoginService,
        private DemoUserService $demoUserService
    ) {}

    public function create(): View
    {
        $this->ensureLocalDemoUsers();

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->ensureLocalDemoUsers();

        $request->authenticate();

        $user = Auth::user();

        Log::debug('Login controller after authenticate', [
            'user_id' => $user?->id,
            'auth_check' => Auth::check(),
            'session_id' => $request->session()->getId(),
        ]);

        if ($user->two_factor_enabled) {
            Auth::logout();
            $request->session()->put('login.id', $user->id);
            $this->twoFactorService->generate($user);

            Log::debug('Login redirected to 2FA', ['user_id' => $user->id]);

            return redirect()->route('two-factor.show');
        }

        $response = $this->authLoginService->completeLogin($request, $user);

        Log::debug('Login complete, redirecting', [
            'user_id' => $user->id,
            'auth_check' => Auth::check(),
            'auth_id' => Auth::id(),
            'redirect' => $response->getTargetUrl(),
            'session_id' => $request->session()->getId(),
        ]);

        return $response;
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::user();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Vous êtes déconnecté.');
    }

    private function ensureLocalDemoUsers(): void
    {
        if (! app()->environment('local') || app()->runningUnitTests()) {
            return;
        }

        if ($this->demoUserService->demoUsersPresent()) {
            return;
        }

        $this->demoUserService->ensureDemoUsersExist();
    }
}
