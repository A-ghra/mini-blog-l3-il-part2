<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthLoginService
{
    public function __construct(private ActivityLogService $logService) {}

    /**
     * Finalise la connexion : session, log, redirection selon rôle / vérification email.
     */
    public function completeLogin(Request $request, User $user, bool $regenerateSession = true): RedirectResponse
    {
        if ($regenerateSession) {
            $request->session()->regenerate();
        }

        try {
            $this->logService->log('login', "Connexion: {$user->email}", $user);
        } catch (\Throwable $exception) {
            Log::warning('Journal connexion ignoré.', ['error' => $exception->getMessage()]);
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Veuillez vérifier votre adresse email pour accéder à votre espace.');
        }

        return redirect()->intended(route($user->role->dashboardRoute()));
    }
}
