@extends('layouts.dashboard')

@section('title', 'Catégories')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Catégories</h1>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</a>
</div>

<form method="GET" action="{{ route('admin.categories.index') }}" class="row g-2 mb-4">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Rechercher..." value="{{ request('search') }}">
    </div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Filtrer</button></div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Nom</th><th>Véhicules</th><th>Statut</th><th></th></tr></thead>
            <tbody>
                @forelse($categories as $category)
                <tr>
                    <td><i class="bi bi-{{ $category->icon ?? 'car-front' }} me-2"></i>{{ $category->name }}</td>
                    <td>{{ $category->vehicles_count }}</td>
                    <td><span class="badge bg-{{ $category->is_active ? 'success' : 'secondary' }}">{{ $category->is_active ? 'Actif' : 'Inactif' }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ?')">Supprimer</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Aucune catégorie</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $categories->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
