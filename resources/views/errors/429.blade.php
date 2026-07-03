@extends('layouts.app')

@section('title', 'Trop de requêtes')

@section('hide_alerts')
@endsection

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 text-center">
            <div class="display-1 text-warning mb-3">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <h1 class="display-4 fw-bold text-dark">429</h1>
            <h2 class="h4 mb-3">Trop de requêtes</h2>
            <p class="text-muted mb-4">
                Vous avez effectué trop de requêtes en peu de temps. Veuillez patienter
                @if (! empty($retryAfter))
                    environ {{ ceil($retryAfter / 60) ?: 1 }} minute(s)
                @else
                    quelques instants
                @endif
                avant de réessayer.
            </p>
            <div class="d-flex gap-2 justify-content-center flex-wrap">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Retour
                </a>
                <a href="{{ route('home') }}" class="btn btn-primary">
                    <i class="bi bi-house me-2"></i>Accueil
                </a>
            </div>
            <p class="text-muted small mt-4 mb-0">
                Cette limitation protège la plateforme contre les abus et garantit un service optimal pour tous.
            </p>
        </div>
    </div>
</div>
@endsection
