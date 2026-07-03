@extends('layouts.dashboard')

@section('title', 'Modifier contrat')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.contracts.show', $contract) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Modifier {{ $contract->contract_number }}</div>
    <div class="card-body">
        <form action="{{ route('admin.contracts.update', $contract) }}" method="POST">
            @csrf @method('PUT')

            @if ($contract->reservation)
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Date début</label>
                    <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $contract->reservation->start_date->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date fin</label>
                    <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $contract->reservation->end_date->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Montant total</label>
                    <input type="number" step="0.01" name="total_amount" class="form-control" value="{{ old('total_amount', $contract->reservation->total_amount) }}">
                </div>
            </div>
            @endif

            <div class="mb-3">
                <label class="form-label">Statut</label>
                <select name="status" class="form-select" required>
                    @foreach (['draft', 'pending_signatures', 'signed', 'cancelled'] as $s)
                        <option value="{{ $s }}" @selected(old('status', $contract->status) === $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Contenu</label>
                <textarea name="content" class="form-control" rows="8">{{ old('content', $contract->content) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Conditions</label>
                <textarea name="terms" class="form-control" rows="3">{{ old('terms', $contract->terms) }}</textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>

        <form action="{{ route('admin.contracts.destroy', $contract) }}" method="POST" class="mt-3" onsubmit="return confirm('Supprimer ce contrat ? Cette action est irréversible.')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">Supprimer le contrat</button>
        </form>
    </div>
</div>
@endsection
