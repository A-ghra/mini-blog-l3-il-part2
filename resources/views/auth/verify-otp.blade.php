@extends('layouts.guest')

@section('title', 'Vérification OTP')

@section('content')
<h2 class="h4 fw-bold mb-3">Authentification à deux facteurs</h2>
<p class="text-muted small mb-4">
    Entrez le code à 6 chiffres envoyé par email (valide {{ $expiryMinutes }} minutes).
</p>

@if ($locked)
    <div class="alert alert-danger">
        Trop de tentatives incorrectes. Réessayez dans
        <span id="lockout-timer">{{ $lockoutSeconds }}</span> secondes.
    </div>
@endif

@if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('two-factor.verify') }}" @if($locked) class="pe-none opacity-50" @endif>
    @csrf
    <div class="mb-3">
        <label for="code" class="form-label">Code OTP</label>
        <input type="text" name="code" id="code"
            class="form-control form-control-lg text-center letter-spacing-2 @error('code') is-invalid @enderror"
            maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code"
            placeholder="000000" required autofocus @disabled($locked)>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary w-100 mb-3" @disabled($locked)>
        <i class="bi bi-shield-check me-2"></i>Vérifier
    </button>
</form>

<div class="text-center mb-3">
    <small class="text-muted">Code expire dans <span id="expiry-timer">{{ $expiryMinutes }}:00</span></small>
</div>

<form method="POST" action="{{ route('two-factor.resend') }}" id="resend-form">
    @csrf
    <button type="submit" class="btn btn-outline-secondary w-100 btn-sm" id="resend-btn"
        @if($cooldown > 0 || $locked) disabled @endif>
        Renvoyer le code
        @if ($cooldown > 0)
            (<span id="resend-timer">{{ $cooldown }}</span>s)
        @endif
    </button>
</form>

<p class="text-muted small text-center mt-4 mb-0">
    <a href="{{ route('login') }}">Retour à la connexion</a>
</p>
@endsection

@push('scripts')
<script>
(function () {
    let expirySeconds = {{ $expiryMinutes * 60 }};
    const expiryEl = document.getElementById('expiry-timer');
    const expiryInterval = setInterval(() => {
        expirySeconds--;
        if (expirySeconds <= 0) {
            clearInterval(expiryInterval);
            expiryEl.textContent = 'expiré';
            return;
        }
        const m = Math.floor(expirySeconds / 60);
        const s = String(expirySeconds % 60).padStart(2, '0');
        expiryEl.textContent = m + ':' + s;
    }, 1000);

    let resendSeconds = {{ $cooldown }};
    const resendBtn = document.getElementById('resend-btn');
    const resendTimer = document.getElementById('resend-timer');
    if (resendSeconds > 0 && resendBtn) {
        const resendInterval = setInterval(() => {
            resendSeconds--;
            if (resendSeconds <= 0) {
                clearInterval(resendInterval);
                resendBtn.disabled = false;
                resendBtn.innerHTML = 'Renvoyer le code';
                return;
            }
            if (resendTimer) resendTimer.textContent = resendSeconds;
        }, 1000);
    }

    @if ($locked)
    let lockoutSeconds = {{ $lockoutSeconds }};
    const lockoutEl = document.getElementById('lockout-timer');
    const lockoutInterval = setInterval(() => {
        lockoutSeconds--;
        if (lockoutSeconds <= 0) {
            clearInterval(lockoutInterval);
            window.location.reload();
            return;
        }
        if (lockoutEl) lockoutEl.textContent = lockoutSeconds;
    }, 1000);
    @endif
})();
</script>
@endpush
