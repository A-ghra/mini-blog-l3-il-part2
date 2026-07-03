@extends('emails.layout')

@section('email_title', 'Confirmation de réservation')

@section('content')
<p>Bonjour <strong>{{ $reservation->client->name }}</strong>,</p>
<p>Votre réservation a bien été enregistrée. Voici le récapitulatif :</p>
<div class="info-box">
    <table>
        <tr><td>Référence</td><td><strong>{{ $reservation->reference }}</strong></td></tr>
        <tr><td>Véhicule</td><td><strong>{{ $reservation->vehicle->title }}</strong></td></tr>
        <tr><td>Date de début</td><td>{{ $reservation->start_date->format('d/m/Y') }}</td></tr>
        <tr><td>Date de fin</td><td>{{ $reservation->end_date->format('d/m/Y') }}</td></tr>
        <tr><td>Durée</td><td>{{ $reservation->days }} jour(s)</td></tr>
        <tr><td>Montant total</td><td><strong>{{ number_format($reservation->total_amount, 2, ',', ' ') }} €</strong></td></tr>
        <tr><td>Caution</td><td>{{ number_format($reservation->deposit_amount, 2, ',', ' ') }} €</td></tr>
        <tr><td>Statut</td><td><strong>{{ $reservation->status->label() }}</strong></td></tr>
    </table>
</div>
<p>Connectez-vous à votre espace client pour suivre l'avancement de votre réservation.</p>
<p style="text-align:center;">
    <a href="{{ route('client.reservations.show', $reservation) }}" class="btn">Voir ma réservation</a>
</p>
<p>Cordialement,<br>L'équipe AutoShare</p>
@endsection
