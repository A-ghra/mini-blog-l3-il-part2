@extends('layouts.dashboard')

@section('title', 'Mes contrats')

@section('content')
<h1 class="h3 mb-4">Mes contrats</h1>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>N°</th><th>Véhicule</th><th>Statut</th><th></th></tr></thead>
            <tbody>
                @forelse($contracts as $contract)
                <tr>
                    <td>{{ $contract->contract_number }}</td>
                    <td>{{ $contract->reservation->vehicle->title }}</td>
                    <td><span class="badge bg-info">{{ $contract->status }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('client.contracts.show', $contract) }}" class="btn btn-sm btn-outline-primary">Voir</a>
                        @if($contract->pdf_path)
                        <a href="{{ route('client.contracts.download', $contract) }}" class="btn btn-sm btn-outline-secondary">PDF</a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Aucun contrat</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $contracts->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
