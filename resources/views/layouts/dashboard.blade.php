<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="notifications-endpoint" content="{{ route('notifications.unread-count') }}">
    <title>@yield('title', 'Tableau de bord') — {{ config('app.name', 'AutoShare') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @include('partials.sidebar')

    <div class="main-content">
        <header class="topbar sticky-top shadow-sm">
            <div class="container-fluid py-3 px-4 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-secondary d-lg-none" type="button" id="sidebarToggle"><i class="bi bi-list"></i></button>
                    <div>
                        <h1 class="h5 mb-0 fw-semibold">@yield('page-title', 'Tableau de bord')</h1>
                        @hasSection('breadcrumb')<nav class="small">@yield('breadcrumb')</nav>@endif
                    </div>
                </div>
                <a href="{{ route('notifications.index') }}" class="btn btn-light position-relative">
                    <i class="bi bi-bell"></i>
                    <span data-notification-count class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" style="font-size:.55rem;">0</span>
                </a>
            </div>
        </header>

        <div class="container-fluid p-4">
            @include('partials.alerts')
            @yield('content')
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
