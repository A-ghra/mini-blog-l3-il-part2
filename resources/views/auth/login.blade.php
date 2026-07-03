@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
<h2 class="h4 fw-bold mb-4">Connexion</h2>

<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Adresse email</label>
        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autofocus autocomplete="username">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Mot de passe</label>
        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="form-check mb-3">
        <input type="checkbox" name="remember" id="remember" class="form-check-input">
        <label for="remember" class="form-check-label">Se souvenir de moi</label>
    </div>
    <button type="submit" class="btn btn-primary w-100 mb-3">Se connecter</button>
    @if (Route::has('password.request'))
        <p class="text-center small mb-0"><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
    @endif
    <p class="text-center small mt-3 mb-0">Pas de compte ? <a href="{{ route('register') }}">S'inscrire</a></p>
</form>
@endsection
