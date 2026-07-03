@extends('emails.layout')

@section('email_title', 'Code de vérification')

@section('content')
<p>Bonjour <strong>{{ $user->name }}</strong>,</p>
<p>Votre code de connexion est :</p>
<div class="otp-code">{{ $plainCode }}</div>
<p style="text-align:center;color:#6c757d;font-size:14px;">
    Ce code expire dans <strong>{{ \App\Services\TwoFactorService::OTP_EXPIRY_MINUTES }} minutes</strong>.
</p>
<p style="font-size:13px;color:#6c757d;">
    Si vous n'êtes pas à l'origine de cette connexion, ignorez cet email et contactez notre support.
</p>
<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
