@extends('layouts.dashboard')

@section('title', 'Modifier catégorie')

@section('content')
<h1 class="h3 mb-4">Modifier {{ $category->name }}</h1>
<div class="card border-0 shadow-sm"><div class="card-body">
    <form action="{{ route('admin.categories.update', $category) }}" method="POST">@csrf @method('PUT')
        <div class="mb-3"><label class="form-label">Nom</label><input type="text" name="name" class="form-control" value="{{ $category->name }}" required></div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3">{{ $category->description }}</textarea></div>
        <div class="mb-3"><label class="form-label">Icône</label><input type="text" name="icon" class="form-control" value="{{ $category->icon }}"></div>
        <button class="btn btn-primary">Mettre à jour</button>
    </form>
</div></div>
@endsection
