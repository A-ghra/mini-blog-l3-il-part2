@extends('layouts.guest')

@section('title', 'Confirmer le mot de passe')

@section('content')
<h2 class="h4 fw-bold mb-3">Zone sécurisée</h2>
<p class="text-muted small mb-4">Veuillez confirmer votre mot de passe pour continuer.</p>

<form method="POST" action="{{ route('password.confirm') }}">
    @csrf
    <div class="mb-3">
        <label for="password" class="form-label">Mot de passe</label>
        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary w-100">Confirmer</button>
</form>
@endsection
