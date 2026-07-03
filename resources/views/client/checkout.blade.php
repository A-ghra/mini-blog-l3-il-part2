@extends('layouts.dashboard')

@section('title', 'Paiement — Checkout')
@section('page-title', 'Payer la caution')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <div class="text-muted small">Réservation</div>
                        <div class="fw-semibold">{{ $reservation->reference }}</div>
                    </div>
                    <div class="text-end">
                        <div class="text-muted small">Véhicule</div>
                        <div class="fw-semibold">{{ $reservation->vehicle->brand?->name }} {{ $reservation->vehicle->model }}</div>
                    </div>
                </div>
                <hr>
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <span class="text-muted">Du</span>
                        {{ $reservation->start_date->format('d/m/Y') }}
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted">Au</span>
                        {{ $reservation->end_date->format('d/m/Y') }}
                    </div>
                </div>
            </div>
        </div>

        <x-labpay-payment-form
            :reservation="$reservation"
            :action="route('client.checkout.pay', $reservation)"
        />

        <a href="{{ route('client.reservations.show', $reservation) }}" class="btn btn-outline-secondary w-100 mt-3">
            Retour à la réservation
        </a>
    </div>
</div>
@endsection
