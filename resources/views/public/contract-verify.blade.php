@extends('layouts.app')

@section('title', 'Vérification contrat')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow">
                <div class="card-header bg-primary text-white"><h4 class="mb-0"><i class="bi bi-shield-check"></i> Vérification de contrat</h4></div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-4">N° Contrat</dt><dd class="col-sm-8">{{ $contract->contract_number }}</dd>
                        <dt class="col-sm-4">Statut</dt><dd class="col-sm-8"><span class="badge bg-{{ $contract->status === 'signed' ? 'success' : 'warning' }}">{{ $contract->status }}</span></dd>
                        <dt class="col-sm-4">Véhicule</dt><dd class="col-sm-8">{{ $contract->reservation->vehicle->title }}</dd>
                        <dt class="col-sm-4">Locataire</dt><dd class="col-sm-8">{{ $contract->reservation->client->name }}</dd>
                        <dt class="col-sm-4">Propriétaire</dt><dd class="col-sm-8">{{ $contract->reservation->owner->name }}</dd>
                    </dl>
                    @if($contract->isFullySigned())
                    <div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> Ce contrat est authentique et entièrement signé.</div>
                    @else
                    <div class="alert alert-warning mb-0">Ce contrat est en attente de signatures.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
