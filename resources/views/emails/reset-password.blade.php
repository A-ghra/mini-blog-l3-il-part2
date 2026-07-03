@extends('emails.layout')

@section('email_title', 'Réinitialisation mot de passe')

@section('content')
<p>Bonjour <strong>{{ $user->name }}</strong>,</p>

<p>Vous recevez cet email car une demande de réinitialisation de mot de passe a été effectuée pour votre compte AutoShare.</p>

<p style="text-align:center;">
    <a href="{{ $resetUrl }}" class="btn">Réinitialiser mon mot de passe</a>
</p>

<div class="info-box">
    <p style="margin:0 0 8px;font-size:14px;"><strong>Informations de sécurité</strong></p>
    <ul style="margin:0;padding-left:18px;font-size:13px;color:#495057;">
        <li>Ce lien expire dans <strong>60 minutes</strong>.</li>
        <li>Il ne peut être utilisé qu'<strong>une seule fois</strong>.</li>
        <li>Votre mot de passe actuel reste valide tant que vous n'en définissez pas un nouveau.</li>
        <li>Nous ne stockons jamais votre mot de passe en clair — il est hashé de façon irréversible.</li>
    </ul>
</div>

<div class="info-box" style="border-left-color:#dc3545;background:#fff5f5;">
    <p style="margin:0;font-size:13px;color:#842029;">
        <strong>Vous n'avez pas demandé cette réinitialisation ?</strong><br>
        Ignorez cet email. Votre mot de passe ne sera pas modifié. Si vous suspectez une activité suspecte, contactez-nous immédiatement.
    </p>
</div>

<p style="font-size:12px;color:#6c757d;word-break:break-all;">
    Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :<br>
    <a href="{{ $resetUrl }}" style="color:#0d6efd;">{{ $resetUrl }}</a>
</p>

<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
