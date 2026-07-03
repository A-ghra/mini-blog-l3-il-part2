@extends('layouts.dashboard')

@section('title', 'Notifications')
@section('page-title', 'Notifications')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 mb-0">Mes notifications</h2>
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button class="btn btn-outline-primary btn-sm">Tout marquer comme lu</button>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="list-group list-group-flush">
        @forelse($notifications as $notification)
            <div class="list-group-item {{ $notification->read_at ? '' : 'bg-light' }}">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="mb-1">{{ $notification->data['message'] ?? 'Notification' }}</p>
                        <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                    </div>
                    @unless($notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-secondary">Lu</button>
                        </form>
                    @endunless
                </div>
            </div>
        @empty
            <div class="list-group-item text-center text-muted py-5">Aucune notification</div>
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="card-footer">{{ $notifications->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
