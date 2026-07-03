<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Events\UserRegistered;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private EmailVerificationService $emailVerificationService) {}

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'email est obligatoire.',
            'email.unique' => 'Cet email est déjà utilisé.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = DB::transaction(function () use ($validated) {
            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['city'] ?? null,
                'role' => UserRole::Client,
                'is_active' => true,
            ]);
        });

        $verificationResult = $this->emailVerificationService->send($user);

        Auth::login($user);
        $request->session()->regenerate();

        try {
            UserRegistered::dispatch($user)->afterResponse();
        } catch (\Throwable $exception) {
            Log::warning('Événement UserRegistered non dispatché.', ['error' => $exception->getMessage()]);
        }

        if (! $verificationResult->sent) {
            return redirect()
                ->route('verification.notice')
                ->withErrors([
                    'email' => 'Votre compte a été créé, mais l\'email de vérification n\'a pas pu être envoyé. Utilisez le bouton « Renvoyer » ou vérifiez la configuration mail.',
                ]);
        }

        return redirect()
            ->route('verification.notice')
            ->with('status', 'verification-link-sent')
            ->with('success', 'Compte créé ! Un lien de vérification a été envoyé à votre adresse email.');
    }
}
