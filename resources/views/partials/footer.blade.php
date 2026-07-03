<footer class="bg-dark text-white pt-5 pb-4 mt-auto">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-car-front-fill text-primary me-2"></i>{{ config('app.name', 'AutoShare') }}
                </h5>
                <p class="text-white-50 small mb-0">Plateforme de location de véhicules entre particuliers.</p>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-uppercase text-white-50 small fw-semibold mb-3">Navigation</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="{{ route('home') }}" class="footer-link">Accueil</a></li>
                    <li class="mb-2"><a href="{{ route('search') }}" class="footer-link">Rechercher</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-uppercase text-white-50 small fw-semibold mb-3">Compte</h6>
                <ul class="list-unstyled small">
                    @auth
                        <li class="mb-2"><a href="{{ route('profile.edit') }}" class="footer-link">Mon profil</a></li>
                    @else
                        <li class="mb-2"><a href="{{ route('login') }}" class="footer-link">Connexion</a></li>
                        <li class="mb-2"><a href="{{ route('register') }}" class="footer-link">Inscription</a></li>
                    @endauth
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <p class="small text-white-50 mb-0">&copy; {{ date('Y') }} {{ config('app.name', 'AutoShare') }}</p>
    </div>
</footer>
