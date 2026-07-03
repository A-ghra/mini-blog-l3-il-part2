@extends('layouts.dashboard')

@section('title', 'Historique')
@section('page-title', 'Mon historique')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Action</th><th>Description</th></tr>
            </thead>
            <tbody>
                @forelse($histories as $history)
                    <tr>
                        <td>{{ $history->created_at->format('d/m/Y H:i') }}</td>
                        <td><span class="badge bg-secondary">{{ $history->action }}</span></td>
                        <td>{{ $history->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">Aucun historique</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $histories->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
