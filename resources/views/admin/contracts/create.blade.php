@extends('layouts.dashboard')

@section('title', 'Nouveau contrat')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.contracts.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Créer un contrat</div>
    <div class="card-body">
        @error('error')<div class="alert alert-danger">{{ $message }}</div>@enderror

        <form action="{{ route('admin.contracts.store') }}" method="POST">
            @csrf

            <ul class="nav nav-tabs mb-4" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-reservation" type="button">Réservation existante</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-new" type="button">Nouvelle réservation</button></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-reservation">
                    <div class="mb-3">
                        <label class="form-label">Réservation sans contrat</label>
                        <select name="reservation_id" class="form-select">
                            <option value="">— Sélectionner —</option>
                            @foreach ($reservations as $res)
                                <option value="{{ $res->id }}" @selected(old('reservation_id') == $res->id)>
                                    {{ $res->reference }} — {{ $res->client?->name }} / {{ $res->vehicle?->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab-new">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Client</label>
                            <select name="client_id" class="form-select">
                                <option value="">— Sélectionner —</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Véhicule</label>
                            <select name="vehicle_id" class="form-select">
                                <option value="">— Sélectionner —</option>
                                @foreach ($vehicles as $vehicle)
                                    <option value="{{ $vehicle->id }}" @selected(old('vehicle_id') == $vehicle->id)>{{ $vehicle->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date début</label>
                            <input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date fin</label>
                            <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tarif journalier</label>
                            <input type="number" step="0.01" name="daily_rate" class="form-control" value="{{ old('daily_rate') }}" placeholder="Auto depuis véhicule">
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Statut <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        @foreach (['draft', 'pending_signatures', 'signed', 'cancelled'] as $s)
                            <option value="{{ $s }}" @selected(old('status', 'pending_signatures') === $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Contenu (optionnel)</label>
                    <textarea name="content" class="form-control" rows="6">{{ old('content') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Conditions</label>
                    <textarea name="terms" class="form-control" rows="3">{{ old('terms') }}</textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-primary mt-4">Créer le contrat</button>
        </form>
    </div>
</div>
@endsection
