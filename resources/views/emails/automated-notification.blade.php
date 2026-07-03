@extends('emails.layout')

@section('email_title', 'Notification AutoShare')

@section('content')
@php
    $titles = [
        'reservation_accepted' => 'Réservation acceptée',
        'reservation_refused' => 'Réservation refusée',
        'payment_accepted' => 'Paiement accepté',
        'payment_refused' => 'Paiement refusé',
        'status_changed' => 'Changement de statut',
        'account_activated' => 'Compte activé',
        'account_deactivated' => 'Compte désactivé',
        'vehicle_return_reminder' => 'Rappel — retour du véhicule',
        'security_alert' => 'Alerte sécurité',
    ];
    $title = $data['title'] ?? ($titles[$notificationType] ?? 'Notification');
@endphp

<p>Bonjour <strong>{{ $user->name }}</strong>,</p>

@if (! empty($data['message']))
    <p>{{ $data['message'] }}</p>
@else
    @switch($notificationType)
        @case('reservation_accepted')
            <p>Votre réservation <strong>{{ $data['reference'] ?? '' }}</strong> a été acceptée.</p>
            @break
        @case('reservation_refused')
            <p>Votre réservation <strong>{{ $data['reference'] ?? '' }}</strong> a été refusée.</p>
            @break
        @case('payment_accepted')
            <p>Votre paiement de <strong>{{ $data['amount'] ?? '' }}</strong> a été accepté.</p>
            @break
        @case('payment_refused')
            <p>Votre paiement a été refusé. Veuillez réessayer ou contacter le support.</p>
            @break
        @case('status_changed')
            <p>Le statut de <strong>{{ $data['entity'] ?? 'votre demande' }}</strong> ({{ $data['reference'] ?? '' }}) est passé de <em>{{ $data['old_status'] ?? '' }}</em> à <strong>{{ $data['new_status'] ?? '' }}</strong>.</p>
            @break
        @case('vehicle_return_reminder')
            <p>Rappel : le véhicule <strong>{{ $data['vehicle'] ?? '' }}</strong> doit être retourné le <strong>{{ $data['return_date'] ?? '' }}</strong>.</p>
            @break
        @default
            <p>Vous avez reçu une nouvelle notification sur AutoShare.</p>
    @endswitch
@endif

@if (! empty($data['reference']) || ! empty($data['amount']) || ! empty($data['vehicle']))
<div class="info-box">
    <table>
        @if (! empty($data['reference']))
            <tr><td>Référence</td><td><strong>{{ $data['reference'] }}</strong></td></tr>
        @endif
        @if (! empty($data['vehicle']))
            <tr><td>Véhicule</td><td><strong>{{ $data['vehicle'] }}</strong></td></tr>
        @endif
        @if (! empty($data['amount']))
            <tr><td>Montant</td><td><strong>{{ $data['amount'] }}</strong></td></tr>
        @endif
        @if (! empty($data['status']))
            <tr><td>Statut</td><td><strong>{{ $data['status'] }}</strong></td></tr>
        @endif
        @if (! empty($data['date']))
            <tr><td>Date</td><td>{{ $data['date'] }}</td></tr>
        @endif
    </table>
</div>
@endif

@if (! empty($data['action_url']))
<p style="text-align:center;">
    <a href="{{ $data['action_url'] }}" class="btn">{{ $data['action_label'] ?? 'Voir les détails' }}</a>
</p>
@endif

<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
