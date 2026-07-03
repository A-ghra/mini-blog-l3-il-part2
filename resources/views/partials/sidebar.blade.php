@php
    $user = auth()->user();
    $isAdmin = $user?->isAdmin();
    $isManager = $user?->isManager();
    $isClient = $user?->isClient();
@endphp

<aside class="sidebar d-flex flex-column p-3" id="sidebar">
    <a href="{{ route('home') }}" class="sidebar-brand d-flex align-items-center gap-2 mb-4">
        <i class="bi bi-car-front-fill text-primary fs-4"></i>
        <span>{{ config('app.name', 'AutoShare') }}</span>
    </a>

    <nav class="nav flex-column flex-grow-1">
        @if ($isAdmin)
            <span class="text-white-50 text-uppercase small fw-semibold px-3 mb-2">Administration</span>
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-people me-2"></i>Utilisateurs</a>
            <a class="nav-link {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}" href="{{ route('admin.brands.index') }}"><i class="bi bi-tags me-2"></i>Marques</a>
            <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="bi bi-grid me-2"></i>Catégories</a>
            <a class="nav-link {{ request()->routeIs('admin.vehicles.*') ? 'active' : '' }}" href="{{ route('admin.vehicles.index') }}"><i class="bi bi-car-front me-2"></i>Véhicules</a>
            <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}"><i class="bi bi-credit-card me-2"></i>Paiements</a>
            <a class="nav-link {{ request()->routeIs('admin.contracts.*') ? 'active' : '' }}" href="{{ route('admin.contracts.index') }}"><i class="bi bi-file-earmark-text me-2"></i>Contrats</a>
            <a class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}" href="{{ route('admin.logs.index') }}"><i class="bi bi-journal-text me-2"></i>Logs</a>
            <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear me-2"></i>Paramètres</a>
        @endif

        @if ($isManager)
            <span class="text-white-50 text-uppercase small fw-semibold px-3 mb-2 {{ $isAdmin ? 'mt-2' : '' }}">Gestionnaire</span>
            <a class="nav-link {{ request()->routeIs('manager.dashboard') ? 'active' : '' }}" href="{{ route('manager.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            <a class="nav-link {{ request()->routeIs('manager.reservations.*') ? 'active' : '' }}" href="{{ route('manager.reservations.index') }}"><i class="bi bi-calendar-check me-2"></i>Réservations</a>
            <a class="nav-link {{ request()->routeIs('manager.payments.*') ? 'active' : '' }}" href="{{ route('manager.payments.index') }}"><i class="bi bi-cash-stack me-2"></i>Paiements</a>
            <a class="nav-link {{ request()->routeIs('manager.contracts.*') ? 'active' : '' }}" href="{{ route('manager.contracts.index') }}"><i class="bi bi-file-earmark-check me-2"></i>Contrats</a>
            <a class="nav-link {{ request()->routeIs('manager.vehicles.*') ? 'active' : '' }}" href="{{ route('manager.vehicles.index') }}"><i class="bi bi-car-front me-2"></i>Véhicules</a>
        @endif

        @if ($isClient)
            <span class="text-white-50 text-uppercase small fw-semibold px-3 mb-2 {{ ($isAdmin || $isManager) ? 'mt-2' : '' }}">Client</span>
            <a class="nav-link {{ request()->routeIs('client.dashboard') ? 'active' : '' }}" href="{{ route('client.dashboard') }}"><i class="bi bi-house me-2"></i>Dashboard</a>
            <a class="nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}" href="{{ route('vehicles.index') }}"><i class="bi bi-car-front me-2"></i>Mes véhicules</a>
            <a class="nav-link {{ request()->routeIs('client.reservations.*') ? 'active' : '' }}" href="{{ route('client.reservations.index') }}"><i class="bi bi-calendar-check me-2"></i>Réservations</a>
            <a class="nav-link {{ request()->routeIs('client.transactions.*') ? 'active' : '' }}" href="{{ route('client.transactions.index') }}"><i class="bi bi-wallet2 me-2"></i>Transactions</a>
            <a class="nav-link {{ request()->routeIs('client.contracts.*') ? 'active' : '' }}" href="{{ route('client.contracts.index') }}"><i class="bi bi-file-earmark-text me-2"></i>Contrats</a>
            <a class="nav-link {{ request()->routeIs('client.history.*') ? 'active' : '' }}" href="{{ route('client.history.index') }}"><i class="bi bi-clock-history me-2"></i>Historique</a>
        @endif

        <span class="text-white-50 text-uppercase small fw-semibold px-3 mb-2 mt-3">Général</span>
        <a class="nav-link {{ request()->routeIs('notifications.index') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a>
        <a class="nav-link" href="{{ route('home') }}"><i class="bi bi-globe me-2"></i>Site public</a>
        <a class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><i class="bi bi-person-gear me-2"></i>Profil</a>
    </nav>

    <div class="border-top border-secondary pt-3 mt-3">
        <div class="d-flex align-items-center gap-2 text-white-50 small mb-2">
            <i class="bi bi-person-circle fs-4"></i>
            <div>
                <div class="text-white">{{ $user->name }}</div>
                <div>{{ $user->role->label() }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm w-100"><i class="bi bi-box-arrow-right me-1"></i>Déconnexion</button>
        </form>
    </div>
</aside>
