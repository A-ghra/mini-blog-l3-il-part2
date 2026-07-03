<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Facture {{ $reservation->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .header { display: table; width: 100%; margin-bottom: 30px; }
        .header-left, .header-right { display: table-cell; vertical-align: top; width: 50%; }
        .header-right { text-align: right; }
        .header h1 { margin: 0; font-size: 24px; color: #0d6efd; }
        .parties { margin-bottom: 25px; }
        .parties table { width: 100%; }
        .parties td { vertical-align: top; width: 50%; padding: 10px; }
        .box { background: #f8f9fa; padding: 12px; border: 1px solid #dee2e6; }
        .items { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .items th { background: #0d6efd; color: #fff; padding: 10px; text-align: left; }
        .items td { padding: 10px; border-bottom: 1px solid #dee2e6; }
        .items .total-row td { font-weight: bold; background: #f8f9fa; }
        .footer { margin-top: 40px; font-size: 10px; color: #6c757d; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <h1>FACTURE</h1>
            <p>N° INV-{{ $reservation->reference }}</p>
            <p>Date : {{ now()->format('d/m/Y') }}</p>
        </div>
        <div class="header-right">
            <strong>AutoShare</strong><br>
            Plateforme de location de véhicules<br>
            contact@autoshare.fr
        </div>
    </div>

    <div class="parties">
        <table>
            <tr>
                <td>
                    <div class="box">
                        <strong>Facturé à</strong><br>
                        {{ $reservation->client->name }}<br>
                        {{ $reservation->client->email }}<br>
                        @if ($reservation->client->address){{ $reservation->client->address }}<br>@endif
                        @if ($reservation->client->city){{ $reservation->client->city }}@endif
                    </div>
                </td>
                <td>
                    <div class="box">
                        <strong>Propriétaire</strong><br>
                        {{ $reservation->owner->name }}<br>
                        {{ $reservation->owner->email }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <p><strong>Réservation :</strong> {{ $reservation->reference }}</p>
    <p><strong>Période :</strong> {{ $reservation->start_date->format('d/m/Y') }} — {{ $reservation->end_date->format('d/m/Y') }} ({{ $reservation->days }} jour(s))</p>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th>Quantité</th>
                <th>Prix unitaire</th>
                <th>Montant</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Location — {{ $reservation->vehicle->title }} ({{ $reservation->vehicle->brand?->name }} {{ $reservation->vehicle->model }})</td>
                <td>{{ $reservation->days }} jour(s)</td>
                <td>{{ number_format($reservation->daily_rate, 2, ',', ' ') }} €</td>
                <td>{{ number_format($reservation->total_amount, 2, ',', ' ') }} €</td>
            </tr>
            <tr class="total-row">
                <td colspan="3" style="text-align:right;">Total HT</td>
                <td>{{ number_format($reservation->total_amount, 2, ',', ' ') }} €</td>
            </tr>
            <tr>
                <td colspan="3" style="text-align:right;">Caution (non incluse)</td>
                <td>{{ number_format($reservation->deposit_amount, 2, ',', ' ') }} €</td>
            </tr>
        </tbody>
    </table>

    @if ($reservation->payments->isNotEmpty())
        <p><strong>Paiements enregistrés :</strong></p>
        <table class="items">
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($reservation->payments as $payment)
                    <tr>
                        <td>{{ $payment->reference }}</td>
                        <td>{{ ucfirst($payment->type) }}</td>
                        <td>{{ number_format($payment->amount, 2, ',', ' ') }} €</td>
                        <td>{{ $payment->status->label() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        AutoShare — Facture générée le {{ now()->format('d/m/Y à H:i') }}
    </div>
</body>
</html>
