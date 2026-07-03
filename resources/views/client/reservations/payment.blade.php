@extends('layouts.dashboard')

@section('title', 'Paiement LabPay')
@section('page-title', 'Paiement en cours')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        @if (session('success') && ! $failedPayment)
            <div class="alert alert-success" id="session-success-alert">{{ session('success') }}</div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h1 class="h5 mb-0"><i class="bi bi-phone me-2"></i>Paiement mobile LabPay</h1>
            </div>
            <div class="card-body">
                <p class="text-muted">Réservation <strong>{{ $reservation->reference }}</strong></p>
                <div class="alert alert-info">
                    <div class="fw-semibold mb-1">Montant de la caution</div>
                    <div class="display-6 text-primary">
                        {{ number_format($pendingPayment?->amount ?? $reservation->deposit_amount, 0, ',', ' ') }}
                        {{ $transaction?->currency ?? 'CDF' }}
                    </div>
                </div>

                @if ($pendingPayment)
                    <div id="payment-status-alert" class="alert alert-warning small">
                        <i class="bi bi-hourglass-split me-1"></i>
                        Paiement en cours…
                    </div>

                    <ol class="small text-muted mb-4">
                        <li>Paiement envoyé sur votre téléphone : <strong>{{ $transaction?->phone ?? $pendingPayment->metadata['phone'] ?? '—' }}</strong></li>
                        <li>Opérateur : <strong>{{ \App\Support\LabPayOperator::label($transaction?->provider ?? $pendingPayment->metadata['operator'] ?? 'mpesa') }}</strong></li>
                        <li>Validez le push USSD avec votre code PIN mobile money</li>
                        @if ($pendingPayment->labpay_reference ?? $transaction?->labpay_reference)
                            <li>Référence LabPay : <code>{{ $pendingPayment->labpay_reference ?? $transaction?->labpay_reference }}</code></li>
                        @else
                            <li class="text-danger">En attente de confirmation LabPay — vérifiez que LABPAY_API_KEY est valide.</li>
                        @endif
                    </ol>

                    <div class="text-center text-muted small" id="polling-message">
                        <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                        Vérification automatique du statut…
                    </div>
                @elseif ($failedPayment)
                    <div class="alert alert-danger small">
                        <i class="bi bi-x-circle me-1"></i>
                        {{ $failedPayment->metadata['failure_reason'] ?? $transaction?->message ?? 'Le paiement a échoué. Veuillez réessayer.' }}
                    </div>
                    <p class="small text-muted mb-3">
                        Numéro utilisé : <strong>{{ $transaction?->phone ?? $failedPayment->metadata['phone'] ?? '—' }}</strong>
                        @if ($failedPayment->labpay_reference ?? $transaction?->labpay_reference)
                            · Réf. LabPay : <code>{{ $failedPayment->labpay_reference ?? $transaction?->labpay_reference }}</code>
                        @endif
                    </p>
                    <div class="alert alert-warning small mb-0">
                        <strong>Pas de push USSD reçu ?</strong>
                        Vérifiez que le numéro saisi est bien la SIM M-Pesa active (avec solde suffisant)
                        et que votre compte marchand LabPay est entièrement configuré sur le portail Labyrinthe RDC.
                    </div>
                @else
                    <div class="alert alert-warning mb-0">Aucun paiement en attente pour cette réservation.</div>
                @endif
            </div>
        </div>
        <a href="{{ route('client.reservations.show', $reservation) }}" class="btn btn-outline-secondary w-100 mt-3">Retour</a>
    </div>
</div>

@if ($pendingPayment)
@push('scripts')
<script>
(function () {
    const statusUrl = @json(route('client.payment-status', $reservation));
    const showUrl = @json(route('client.reservations.show', $reservation));
    const alertEl = document.getElementById('payment-status-alert');
    const pollEl = document.getElementById('polling-message');

    function poll() {
        fetch(statusUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'completed' || data.transaction_status === 'success') {
                    alertEl.className = 'alert alert-success small';
                    alertEl.innerHTML = '<i class="bi bi-check-circle me-1"></i>Paiement effectué avec succès.';
                    pollEl.textContent = '';
                    setTimeout(() => window.location.href = showUrl, 2000);
                    return;
                }
                if (data.status === 'failed' || data.transaction_status === 'failed') {
                    const sessionAlert = document.getElementById('session-success-alert');
                    if (sessionAlert) sessionAlert.remove();
                    const reason = data.message || 'Le paiement a échoué. Veuillez réessayer.';
                    alertEl.className = 'alert alert-danger small';
                    alertEl.innerHTML = '<i class="bi bi-x-circle me-1"></i>' + reason;
                    pollEl.innerHTML = '<span class="text-muted">Aucun push reçu : vérifiez votre SIM M-Pesa et votre compte marchand LabPay.</span>';
                    return;
                }
                if (data.transaction_status === 'cancelled') {
                    alertEl.className = 'alert alert-secondary small';
                    alertEl.innerHTML = '<i class="bi bi-slash-circle me-1"></i>Paiement annulé.';
                    pollEl.textContent = '';
                    return;
                }
                pollEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> En attente de validation mobile…';
                setTimeout(poll, 5000);
            })
            .catch(() => setTimeout(poll, 8000));
    }

    setTimeout(poll, 3000);
})();
</script>
@endpush
@endif
@endsection
