<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Reçu {{ $payment->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 22px; color: #198754; }
        .amount-box { text-align: center; background: #f8f9fa; padding: 20px; margin: 25px 0; border: 1px solid #dee2e6; }
        .amount { font-size: 28px; font-weight: bold; color: #198754; }
        table { width: 100%; border-collapse: collapse; }
        table td, table th { padding: 8px; border-bottom: 1px solid #dee2e6; }
        table th { text-align: left; width: 40%; color: #6c757d; }
        .footer { margin-top: 40px; text-align: center; font-size: 10px; color: #6c757d; border-top: 1px solid #dee2e6; padding-top: 15px; }
        .stamp { text-align: center; color: #198754; font-weight: bold; font-size: 14px; margin-top: 20px; border: 2px solid #198754; display: inline-block; padding: 8px 20px; }
    </style>
</head>
<body>
    @php
        $transaction = $payment->transactions()->latest()->first();
        $currency = $transaction?->currency ?? ($payment->metadata['currency'] ?? 'USD');
        $phone = $transaction?->phone ?? ($payment->metadata['phone'] ?? null);
        $provider = $transaction?->provider ?? ($payment->metadata['provider'] ?? 'LabPay');
        $labpayRef = $transaction?->labpay_reference ?? $payment->labpay_reference;
    @endphp

    <div class="header">
        <h1>REÇU DE PAIEMENT</h1>
        <p>Référence : {{ $payment->reference }}</p>
    </div>

    <table>
        <tr><th>Client</th><td>{{ $payment->user->name }}</td></tr>
        <tr><th>Email</th><td>{{ $payment->user->email }}</td></tr>
        @if ($payment->reservation)
            <tr><th>Réservation</th><td>{{ $payment->reservation->reference }}</td></tr>
            <tr><th>Véhicule</th><td>{{ $payment->reservation->vehicle?->title }}</td></tr>
        @endif
        <tr><th>Fournisseur</th><td>{{ $provider }}</td></tr>
        @if ($phone)
            <tr><th>Numéro Mobile Money</th><td>{{ $phone }}</td></tr>
        @endif
        @if ($labpayRef)
            <tr><th>Référence LabPay</th><td>{{ $labpayRef }}</td></tr>
        @endif
        <tr><th>Statut</th><td>{{ $payment->status->label() }}</td></tr>
        <tr><th>Date de paiement</th><td>{{ $payment->paid_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}</td></tr>
    </table>

    <div class="amount-box">
        <div>Montant payé</div>
        <div class="amount">{{ number_format($payment->amount, 2, ',', ' ') }} {{ $currency }}</div>
    </div>

    <div style="text-align:center;">
        <span class="stamp">PAYÉ</span>
    </div>

    <div class="footer">
        AutoShare — Reçu généré le {{ now()->format('d/m/Y à H:i') }}<br>
        Ce document fait foi de paiement LabPay.
    </div>
</body>
</html>
