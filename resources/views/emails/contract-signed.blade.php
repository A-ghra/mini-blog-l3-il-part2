@extends('emails.layout')

@section('email_title', 'Contrat signé')

@section('content')
@php
    $reservation = $contract->reservation;
@endphp
<p>Bonjour,</p>
<p>Votre contrat de location a été signé avec succès.</p>
<div class="info-box">
    <table>
        <tr><td>N° contrat</td><td><strong>{{ $contract->contract_number }}</strong></td></tr>
        <tr><td>Réservation</td><td><strong>{{ $reservation->reference }}</strong></td></tr>
        <tr><td>Véhicule</td><td><strong>{{ $reservation->vehicle->title ?? 'N/A' }}</strong></td></tr>
        <tr><td>Date début</td><td>{{ $reservation->start_date?->format('d/m/Y') }}</td></tr>
        <tr><td>Date fin</td><td>{{ $reservation->end_date?->format('d/m/Y') }}</td></tr>
        <tr><td>Statut</td><td><strong>Signé</strong></td></tr>
    </table>
</div>
<p style="text-align:center;">
    <a href="{{ route('contracts.verify', $contract) }}" class="btn">Vérifier le contrat</a>
</p>
<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
