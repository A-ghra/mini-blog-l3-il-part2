@extends('layouts.guest')

@section('title', 'Mot de passe oublié')

@section('content')
<div class="text-center mb-4">
    <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex p-3 mb-3">
        <i class="bi bi-key fs-2 text-primary"></i>
    </div>
    <h2 class="h4 fw-bold mb-2">Mot de passe oublié ?</h2>
    <p class="text-muted small mb-0">
        Saisissez votre adresse email. Si un compte existe, vous recevrez un lien sécurisé de réinitialisation.
    </p>
</div>

<form method="POST" action="{{ route('password.email') }}" id="forgot-password-form">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Adresse email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}"
                   placeholder="vous@exemple.com"
                   required autofocus autocomplete="email">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="alert alert-light border small mb-3">
        <i class="bi bi-shield-check text-primary me-1"></i>
        Pour des raisons de sécurité, le même message s'affichera que l'email existe ou non.
        Le lien expire après <strong>60 minutes</strong>.
    </div>

    <button type="submit" class="btn btn-primary w-100" id="submit-btn">
        <span class="btn-label"><i class="bi bi-send me-1"></i> Envoyer le lien</span>
        <span class="btn-loading d-none">
            <span class="spinner-border spinner-border-sm me-1"></span> Envoi en cours…
        </span>
    </button>

    <p class="text-center small mt-3 mb-0">
        <a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Retour à la connexion</a>
    </p>
</form>

@push('scripts')
<script>
document.getElementById('forgot-password-form')?.addEventListener('submit', function () {
    const btn = document.getElementById('submit-btn');
    btn.disabled = true;
    btn.querySelector('.btn-label')?.classList.add('d-none');
    btn.querySelector('.btn-loading')?.classList.remove('d-none');
});
</script>
@endpush
@endsection
