@extends('emails.layout')

@section('email_title', 'Confirmez votre email')

@section('content')
<p>Bonjour <strong>{{ $user->name }}</strong>,</p>
<p>
    Merci de vous être inscrit sur AutoShare. Pour activer votre compte et accéder à toutes les fonctionnalités,
    veuillez confirmer votre adresse email en cliquant sur le bouton ci-dessous.
</p>
<p style="text-align:center;">
    <a href="{{ $verificationUrl }}" class="btn">Confirmer mon adresse email</a>
</p>
<div class="info-box">
    <p style="margin:0;font-size:13px;color:#6c757d;">
        Ce lien est sécurisé et expire dans <strong>60 minutes</strong>.
        Si vous n'avez pas créé de compte, ignorez cet email.
    </p>
</div>
<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
