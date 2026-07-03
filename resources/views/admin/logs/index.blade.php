@extends('layouts.dashboard')

@section('title', 'Journaux')

@section('content')
<h1 class="h3 mb-4">Journaux d'activité</h1>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Rechercher dans les messages…">
            </div>
            <div class="col-md-2">
                <select name="level" class="form-select form-select-sm">
                    <option value="">Tous niveaux</option>
                    @foreach (['info', 'warning', 'error'] as $level)
                        <option value="{{ $level }}" @selected(request('level') === $level)>{{ ucfirst($level) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
            </div>
            <div class="col-md-2">
                <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Niveau</th><th>Action</th><th>Message</th><th>Utilisateur</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="small">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td><span class="badge bg-{{ $log->level === 'error' ? 'danger' : ($log->level === 'warning' ? 'warning text-dark' : 'secondary') }}">{{ $log->level }}</span></td>
                    <td><code class="small">{{ $log->action }}</code></td>
                    <td>{{ Str::limit($log->message, 80) }}</td>
                    <td>{{ $log->user?->name ?? 'Système' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Aucun journal.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())
        <div class="card-footer bg-white">{{ $logs->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
