@extends('layouts.guest')

@section('title', 'Vérification email')

@section('content')
<h2 class="h4 fw-bold mb-3">Vérifiez votre email</h2>

@error('email')
    <div class="alert alert-danger small">{{ $message }}</div>
@enderror

@if (session('status') === 'verification-link-sent')
    <div class="alert alert-success small">
        Un lien de vérification a été envoyé à <strong>{{ auth()->user()->email }}</strong>.
    </div>
@else
    <p class="text-muted small mb-4">
        Pour activer votre compte, nous devons confirmer votre adresse email.
        Cliquez sur le bouton ci-dessous pour recevoir un lien de vérification.
    </p>
@endif

<form method="POST" action="{{ route('verification.send') }}" class="d-inline">
    @csrf
    <button type="submit" class="btn btn-outline-primary btn-sm">Renvoyer l'email de vérification</button>
</form>

<form method="POST" action="{{ route('logout') }}" class="mt-3">
    @csrf
    <button type="submit" class="btn btn-link btn-sm p-0">Se déconnecter</button>
</form>
@endsection
