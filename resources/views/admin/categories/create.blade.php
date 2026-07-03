@extends('layouts.dashboard')

@section('title', 'Nouvelle catégorie')

@section('content')
<h1 class="h3 mb-4">Nouvelle catégorie</h1>
<div class="card border-0 shadow-sm"><div class="card-body">
    <form action="{{ route('admin.categories.store') }}" method="POST">@csrf
        <div class="mb-3"><label class="form-label">Nom</label><input type="text" name="name" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
        <div class="mb-3"><label class="form-label">Icône Bootstrap</label><input type="text" name="icon" class="form-control" placeholder="car-front"></div>
        <button class="btn btn-primary">Enregistrer</button>
    </form>
</div></div>
@endsection
