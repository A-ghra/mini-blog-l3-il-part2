@extends('layouts.dashboard')

@section('title', 'Mon profil')
@section('page-title', 'Mon profil')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h5 class="mb-0">Informations personnelles</h5></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nom</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3">Enregistrer</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white"><h5 class="mb-0">Changer le mot de passe</h5></div>
            <div class="card-body">
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Mot de passe actuel</label>
                        <input type="password" name="current_password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" required>
                        @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nouveau mot de passe</label>
                        <input type="password" name="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" required>
                        @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirmer</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-outline-primary">Mettre à jour le mot de passe</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Authentification 2FA</h5></div>
            <div class="card-body">
                <p class="text-muted small">Recevez un code OTP par email à chaque connexion.</p>
                <p class="mb-2">
                    Statut :
                    <span class="badge bg-{{ $user->two_factor_enabled ? 'success' : 'secondary' }}">
                        {{ $user->two_factor_enabled ? 'Activée' : 'Désactivée' }}
                    </span>
                </p>
                <form method="POST" action="{{ route('profile.2fa') }}">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label">Mot de passe actuel</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-{{ $user->two_factor_enabled ? 'danger' : 'success' }} w-100">
                        {{ $user->two_factor_enabled ? 'Désactiver le 2FA' : 'Activer le 2FA' }}
                    </button>
                </form>
            </div>
        </div>
        <div class="card border-0 shadow-sm border-danger">
            <div class="card-header bg-white text-danger"><h5 class="mb-0">Supprimer le compte</h5></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.destroy') }}" data-confirm="Supprimer définitivement votre compte ?">
                    @csrf
                    @method('DELETE')
                    <div class="mb-3">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" name="password" class="form-control @error('password', 'userDeletion') is-invalid @enderror" required>
                        @error('password', 'userDeletion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-danger w-100">Supprimer mon compte</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
