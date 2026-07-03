@extends('layouts.dashboard')

@section('title', 'Nouvelle marque')

@section('content')
<h1 class="h3 mb-4">Nouvelle marque</h1>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form action="{{ route('admin.brands.store') }}" method="POST">@csrf
            <div class="mb-3">
                <label class="form-label">Nom</label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" id="active" checked>
                <label class="form-check-label" for="active">Actif</label>
            </div>
            <button class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('admin.brands.index') }}" class="btn btn-outline-secondary">Annuler</a>
        </form>
    </div>
</div>
@endsection
