@extends('layouts.app')

@section('title', 'Service indisponible')

@section('hide_alerts')
@endsection

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 text-center">
            <div class="display-1 text-danger mb-3">
                <i class="bi bi-database-x"></i>
            </div>
            <h1 class="display-4 fw-bold text-dark">503</h1>
            <h2 class="h4 mb-3">Base de données indisponible</h2>
            <p class="text-muted mb-4">
                La connexion à la base de données MySQL n'a pas pu être établie.
                Le service est peut-être arrêté ou la configuration est incorrecte.
            </p>
            <div class="alert alert-light border text-start small text-muted">
                <strong>Démarrage rapide (développement local) :</strong>
                <pre class="mb-0 mt-2"><code>bash scripts/start-mariadb.sh
php artisan migrate --seed</code></pre>
            </div>
            <div class="d-flex gap-2 justify-content-center flex-wrap mt-4">
                <a href="{{ route('home') }}" class="btn btn-primary">
                    <i class="bi bi-arrow-clockwise me-2"></i>Réessayer
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
