@extends('layouts.dashboard')

@section('page-title', 'Tableau de bord administrateur')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Utilisateurs</p>
                        <h2 class="h3 fw-bold mb-0">{{ number_format($stats['users']) }}</h2>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                        <i class="bi bi-people text-primary fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Véhicules</p>
                        <h2 class="h3 fw-bold mb-0">{{ number_format($stats['vehicles']) }}</h2>
                        <div class="small text-success">{{ $stats['vehicles_available'] }} disponibles</div>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 p-3">
                        <i class="bi bi-car-front text-success fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Réservations</p>
                        <h2 class="h3 fw-bold mb-0">{{ number_format($stats['reservations']) }}</h2>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3">
                        <i class="bi bi-calendar-check text-info fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Revenus</p>
                        <h2 class="h3 fw-bold mb-0">{{ number_format($stats['revenue'], 0, ',', ' ') }} {{ $currency }}</h2>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                        <i class="bi bi-currency-dollar text-warning fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Paiements</p>
                        <h2 class="h3 fw-bold mb-0">{{ number_format($stats['payments']) }}</h2>
                    </div>
                    <div class="rounded-circle bg-secondary bg-opacity-10 p-3">
                        <i class="bi bi-credit-card text-secondary fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Contrats</p>
                        <h2 class="h3 fw-bold mb-0">{{ number_format($stats['contracts']) }}</h2>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3">
                        <i class="bi bi-file-earmark-text text-danger fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-bar-chart me-2"></i>Revenus mensuels ({{ date('Y') }})
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold text-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>Alertes
            </div>
            <div class="card-body p-0">
                @forelse ($alerts as $alert)
                    <div class="p-3 @if (!$loop->last) border-bottom @endif">
                        <div class="small text-muted">{{ $alert->created_at->format('d/m/Y H:i') }}</div>
                        <div class="fw-semibold">{{ $alert->action }}</div>
                        <div class="small text-muted">{{ Str::limit($alert->message, 80) }}</div>
                    </div>
                @empty
                    <div class="p-4 text-center text-muted small">Aucune alerte récente.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Nouveaux utilisateurs</span>
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($recentUsers as $user)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="fw-semibold">{{ $user->name }}</div>
                                <div class="small text-muted">{{ $user->email }}</div>
                            </div>
                            <span class="badge bg-light text-dark">{{ $user->role->label() }}</span>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">Aucun utilisateur récent.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Réservations récentes</div>
            <div class="list-group list-group-flush">
                @forelse ($recentReservations as $reservation)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-semibold small">{{ $reservation->reference }}</span>
                            <span class="badge bg-{{ $reservation->status->badgeClass() }}">{{ $reservation->status->label() }}</span>
                        </div>
                        <div class="small text-muted">
                            {{ $reservation->client?->name }} · {{ $reservation->vehicle?->title }}
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">Aucune réservation récente.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Transactions</span>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-primary">Paiements</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($recentTransactions as $txn)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-semibold small">{{ $txn->reference }}</span>
                            <span class="badge bg-{{ $txn->status->badgeClass() }}">{{ $txn->status->label() }}</span>
                        </div>
                        <div class="small text-muted">{{ $txn->user?->name }} · {{ number_format($txn->amount, 0) }} {{ $currency }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">Aucune transaction.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Activité récente</div>
            <div class="list-group list-group-flush">
                @forelse ($recentActivities as $activity)
                    <div class="list-group-item">
                        <div class="small text-muted">{{ $activity->created_at->diffForHumans() }}</div>
                        <div class="fw-semibold small">{{ $activity->action }}</div>
                        <div class="small text-muted">{{ $activity->user?->name ?? 'Système' }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">Aucune activité récente.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const monthLabels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
    const monthlyData = @json($monthlyRevenue);
    const revenueValues = monthLabels.map((_, i) => monthlyData[i + 1] ?? 0);

    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: monthLabels,
            datasets: [{
                label: 'Revenus ({{ $currency }})',
                data: revenueValues,
                backgroundColor: 'rgba(13, 110, 253, 0.7)',
                borderColor: 'rgb(13, 110, 253)',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (v) => v.toLocaleString('fr-FR') + ' {{ $currency }}' }
                }
            }
        }
    });
</script>
@endpush
