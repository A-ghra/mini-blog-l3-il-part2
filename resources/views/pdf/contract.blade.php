<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Contrat {{ $contract->contract_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; line-height: 1.5; }
        .header { text-align: center; border-bottom: 2px solid #0d6efd; padding-bottom: 15px; margin-bottom: 25px; }
        .header h1 { margin: 0; font-size: 20px; color: #0d6efd; }
        .section { margin-bottom: 20px; }
        .section h2 { font-size: 14px; background: #f8f9fa; padding: 8px; margin: 0 0 10px; border-left: 4px solid #0d6efd; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table td, table th { padding: 6px 8px; border: 1px solid #dee2e6; text-align: left; }
        table th { background: #f8f9fa; width: 35%; }
        .signatures { margin-top: 40px; }
        .signatures table td { border: none; width: 50%; vertical-align: top; padding-top: 30px; }
        .signature-line { border-top: 1px solid #333; margin-top: 50px; padding-top: 5px; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #6c757d; }
    </style>
</head>
<body>
    @php
        $reservation = $contract->reservation;
        $vehicle = $reservation->vehicle;
        $client = $reservation->client;
        $owner = $reservation->owner;
    @endphp

    <div class="header">
        <h1>CONTRAT DE LOCATION DE VÉHICULE</h1>
        <p>N° {{ $contract->contract_number }} — Date : {{ now()->format('d/m/Y') }}</p>
    </div>

    <div class="section">
        <h2>Parties au contrat</h2>
        <table>
            <tr>
                <th>Propriétaire (Bailleur)</th>
                <td>{{ $owner->name }} — {{ $owner->email }}</td>
            </tr>
            <tr>
                <th>Locataire (Client)</th>
                <td>{{ $client->name }} — {{ $client->email }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>Véhicule loué</h2>
        <table>
            <tr><th>Désignation</th><td>{{ $vehicle->title }}</td></tr>
            <tr><th>Marque / Modèle</th><td>{{ $vehicle->brand?->name }} {{ $vehicle->model }} ({{ $vehicle->year }})</td></tr>
            <tr><th>Immatriculation</th><td>{{ $vehicle->plate_number }}</td></tr>
            <tr><th>Couleur</th><td>{{ $vehicle->color }}</td></tr>
        </table>
    </div>

    <div class="section">
        <h2>Conditions de location</h2>
        <table>
            <tr><th>Référence réservation</th><td>{{ $reservation->reference }}</td></tr>
            <tr><th>Date de début</th><td>{{ $reservation->start_date->format('d/m/Y') }}</td></tr>
            <tr><th>Date de fin</th><td>{{ $reservation->end_date->format('d/m/Y') }}</td></tr>
            <tr><th>Durée</th><td>{{ $reservation->days }} jour(s)</td></tr>
            <tr><th>Tarif journalier</th><td>{{ number_format($reservation->daily_rate, 2, ',', ' ') }} €</td></tr>
            <tr><th>Montant total</th><td>{{ number_format($reservation->total_amount, 2, ',', ' ') }} €</td></tr>
            <tr><th>Caution</th><td>{{ number_format($reservation->deposit_amount, 2, ',', ' ') }} €</td></tr>
        </table>
    </div>

    @if ($contract->terms)
        <div class="section">
            <h2>Conditions générales</h2>
            <p>{!! nl2br(e($contract->terms)) !!}</p>
        </div>
    @endif

    @if ($contract->content)
        <div class="section">
            <h2>Contenu du contrat</h2>
            <p>{!! nl2br(e($contract->content)) !!}</p>
        </div>
    @endif

    <div class="signatures">
        <table>
            <tr>
                <td>
                    <strong>Le propriétaire</strong>
                    <div class="signature-line">{{ $owner->name }}</div>
                    @if ($contract->signed_at_owner)
                        <small>Signé le {{ $contract->signed_at_owner->format('d/m/Y H:i') }}</small>
                    @endif
                </td>
                <td>
                    <strong>Le locataire</strong>
                    <div class="signature-line">{{ $client->name }}</div>
                    @if ($contract->signed_at_client)
                        <small>Signé le {{ $contract->signed_at_client->format('d/m/Y H:i') }}</small>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Document généré par AutoShare — {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
