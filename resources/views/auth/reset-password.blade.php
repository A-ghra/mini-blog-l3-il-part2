@extends('layouts.guest')

@section('title', 'Réinitialiser le mot de passe')

@section('content')
<div class="text-center mb-4">
    <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex p-3 mb-3">
        <i class="bi bi-lock fs-2 text-success"></i>
    </div>
    <h2 class="h4 fw-bold mb-2">Nouveau mot de passe</h2>
    <p class="text-muted small mb-0">Choisissez un mot de passe fort d'au moins 8 caractères.</p>
</div>

<form method="POST" action="{{ route('password.store') }}" id="reset-password-form">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div class="mb-3">
        <label for="email" class="form-label">Adresse email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email', $request->email) }}"
                   required autocomplete="email">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Nouveau mot de passe</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="password"
                   class="form-control @error('password') is-invalid @enderror"
                   required autocomplete="new-password"
                   minlength="8">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-text">Minimum 8 caractères.</div>
    </div>

    <div class="mb-3">
        <label for="password_confirmation" class="form-label">Confirmer le mot de passe</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password" name="password_confirmation" id="password_confirmation"
                   class="form-control" required autocomplete="new-password" minlength="8">
        </div>
    </div>

    <button type="submit" class="btn btn-success w-100">
        <i class="bi bi-check-circle me-1"></i> Réinitialiser le mot de passe
    </button>

    <p class="text-center small mt-3 mb-0">
        <a href="{{ route('login') }}">Retour à la connexion</a>
    </p>
</form>
@endsection
