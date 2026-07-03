@extends('layouts.dashboard')

@section('title', 'Modifier marque')

@section('content')
<h1 class="h3 mb-4">Modifier {{ $brand->name }}</h1>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form action="{{ route('admin.brands.update', $brand) }}" method="POST">@csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label">Nom</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $brand->name) }}" required>
            </div>
            <div class="form-check mb-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" id="active" @checked(old('is_active', $brand->is_active))>
                <label class="form-check-label" for="active">Actif</label>
            </div>
            <button class="btn btn-primary">Mettre à jour</button>
        </form>
    </div>
</div>
@endsection
