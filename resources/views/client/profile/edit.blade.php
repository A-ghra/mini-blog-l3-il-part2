@extends('layouts.dashboard')

@section('title', 'Mon profil')
@section('page-title', 'Mon profil')

@section('content')
<h1 class="h3 mb-4">Mon profil</h1>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <form action="{{ route('client.profile.update') }}" method="POST">@csrf @method('PATCH')
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nom</label><input type="text" name="name" class="form-control" value="{{ $user->name }}" required></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" value="{{ $user->email }}" disabled></div>
                    <div class="col-md-6"><label class="form-label">Téléphone</label><input type="text" name="phone" class="form-control" value="{{ $user->phone }}"></div>
                    <div class="col-md-6"><label class="form-label">Ville</label><input type="text" name="city" class="form-control" value="{{ $user->city }}"></div>
                    <div class="col-12"><label class="form-label">Adresse</label><input type="text" name="address" class="form-control" value="{{ $user->address }}"></div>
                    <div class="col-md-6"><label class="form-label">N° Permis</label><input type="text" name="license_number" class="form-control" value="{{ $user->license_number }}"></div>
                </div>
                <button class="btn btn-primary mt-3">Enregistrer</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h6>Authentification 2FA</h6>
            <p class="text-muted small">Recevez un code OTP par email à chaque connexion.</p>
            <p class="mb-2">
                Statut :
                <span class="badge bg-{{ $user->two_factor_enabled ? 'success' : 'secondary' }}">
                    {{ $user->two_factor_enabled ? 'Activée' : 'Désactivée' }}
                </span>
            </p>
            <form action="{{ route('client.profile.2fa') }}" method="POST">
                @csrf @method('PATCH')
                <div class="mb-3">
                    <label class="form-label">Mot de passe actuel</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-{{ $user->two_factor_enabled ? 'danger' : 'success' }} w-100">
                    {{ $user->two_factor_enabled ? 'Désactiver le 2FA' : 'Activer le 2FA' }}
                </button>
            </form>
        </div></div>
    </div>
</div>
@endsection
