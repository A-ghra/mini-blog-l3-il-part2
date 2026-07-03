@extends('layouts.guest')

@section('title', 'Vérification 2FA')

@section('content')
<h2 class="h4 fw-bold mb-3">Authentification à deux facteurs</h2>
<p class="text-muted small mb-4">Entrez le code à 6 chiffres envoyé par email (valide 5 minutes).</p>

<form method="POST" action="{{ route('two-factor.verify') }}">
    @csrf
    <div class="mb-3">
        <label for="code" class="form-label">Code OTP</label>
        <input type="text" name="code" id="code" class="form-control form-control-lg text-center @error('code') is-invalid @enderror" maxlength="6" pattern="[0-9]{6}" required autofocus>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary w-100 mb-3">Vérifier</button>
</form>

<form method="POST" action="{{ route('two-factor.resend') }}">
    @csrf
    <button type="submit" class="btn btn-outline-secondary w-100 btn-sm">Renvoyer le code</button>
</form>
@endsection
