@extends('emails.layout')

@section('email_title', 'Confirmation de paiement')

@section('content')
<p>Bonjour <strong>{{ $payment->user->name }}</strong>,</p>
<p>Nous confirmons la réception de votre paiement.</p>
<div class="otp-code" style="color:#198754;background:#d1e7dd;">{{ number_format($payment->amount, 2, ',', ' ') }} €</div>
<div class="info-box">
    <table>
        <tr><td>Référence paiement</td><td><strong>{{ $payment->reference }}</strong></td></tr>
        <tr><td>Type</td><td>{{ ucfirst($payment->type) }}</td></tr>
        <tr><td>Statut</td><td><strong>{{ $payment->status->label() }}</strong></td></tr>
        @if ($payment->reservation)
            <tr><td>Réservation</td><td>{{ $payment->reservation->reference }}</td></tr>
        @endif
        @if ($payment->paid_at)
            <tr><td>Date</td><td>{{ $payment->paid_at->format('d/m/Y H:i') }}</td></tr>
        @endif
        @if ($payment->payment_method)
            <tr><td>Méthode</td><td>{{ $payment->payment_method }}</td></tr>
        @endif
    </table>
</div>
<p>Un reçu PDF est disponible dans votre espace client.</p>
<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
