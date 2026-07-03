@extends('layouts.dashboard')

@section('page-title', 'Réservation ' . $reservation->reference)

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Détails de la réservation</span>
                <span class="badge bg-{{ $reservation->status->badgeClass() }} fs-6">{{ $reservation->status->label() }}</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="text-muted small">Référence</div>
                        <div class="fw-semibold">{{ $reservation->reference }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Durée</div>
                        <div class="fw-semibold">{{ $reservation->days }} jour(s)</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Date de début</div>
                        <div class="fw-semibold">{{ $reservation->start_date->format('d/m/Y') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Date de fin</div>
                        <div class="fw-semibold">{{ $reservation->end_date->format('d/m/Y') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Tarif journalier</div>
                        <div class="fw-semibold">{{ number_format($reservation->daily_rate, 2, ',', ' ') }} €</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Montant total</div>
                        <div class="fw-semibold text-primary">{{ number_format($reservation->total_amount, 2, ',', ' ') }} €</div>
                    </div>
                    @if ($reservation->notes)
                        <div class="col-12">
                            <div class="text-muted small">Notes</div>
                            <div>{{ $reservation->notes }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Véhicule</div>
            <div class="card-body">
                <div class="d-flex gap-3">
                    @if ($reservation->vehicle?->main_image)
                        <img src="{{ asset('storage/' . $reservation->vehicle->main_image) }}" alt="" class="rounded" style="width: 120px; height: 80px; object-fit: cover;">
                    @endif
                    <div>
                        <h3 class="h6 fw-semibold mb-1">{{ $reservation->vehicle?->title }}</h3>
                        <p class="text-muted small mb-1">{{ $reservation->vehicle?->brand?->name }} · {{ $reservation->vehicle?->model }}</p>
                        <a href="{{ route('catalog.show', $reservation->vehicle) }}" class="btn btn-sm btn-outline-primary">Voir l'annonce</a>
                    </div>
                </div>
            </div>
        </div>

        @if ($reservation->payments->isNotEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Paiements</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Référence</th>
                                <th>Type</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reservation->payments as $payment)
                                <tr>
                                    <td>{{ $payment->reference }}</td>
                                    <td>{{ ucfirst($payment->type) }}</td>
                                    <td>{{ number_format($payment->amount, 2, ',', ' ') }} €</td>
                                    <td><span class="badge bg-secondary">{{ $payment->status->label() }}</span></td>
                                    <td class="small">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if (in_array($reservation->status->value, ['deposit_paid', 'confirmed', 'completed']))
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Laisser un avis</div>
                <div class="card-body">
                    <form action="{{ route('client.reviews.store', $reservation) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Note (1-5)</label>
                            <select name="rating" class="form-select" required>
                                @for ($i = 5; $i >= 1; $i--)
                                    <option value="{{ $i }}">{{ $i }} étoile(s)</option>
                                @endfor
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Commentaire</label>
                            <textarea name="comment" class="form-control" rows="3" required minlength="10"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Publier mon avis</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Propriétaire</div>
            <div class="card-body">
                <div class="fw-semibold">{{ $reservation->owner?->name }}</div>
                <div class="text-muted small">{{ $reservation->owner?->email }}</div>
                @if ($reservation->owner?->phone)
                    <div class="text-muted small mt-1"><i class="bi bi-telephone"></i> {{ $reservation->owner->phone }}</div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Caution</span>
                    <strong>{{ number_format($reservation->deposit_amount, 0, ',', ' ') }} CDF</strong>
                </div>

                @if ($reservation->status->value === 'pending')
                    <a href="{{ route('client.checkout', $reservation) }}" class="btn btn-success btn-lg w-100">
                        <i class="bi bi-phone me-2"></i>Payer la caution (LabPay)
                    </a>
                    <p class="text-muted small mt-2 mb-0">M-Pesa, Orange Money ou Airtel Money — paiement réel via LabPay.</p>
                @endif

                @if ($reservation->contract)
                    <div class="alert alert-success mt-3 mb-0 small">
                        <i class="bi bi-file-earmark-check me-1"></i>
                        Contrat n° {{ $reservation->contract->contract_number }}
                    </div>
                @endif
            </div>
        </div>

        <a href="{{ route('client.reservations.index') }}" class="btn btn-outline-secondary w-100">
            <i class="bi bi-arrow-left me-2"></i>Retour aux réservations
        </a>
    </div>
</div>
@endsection
