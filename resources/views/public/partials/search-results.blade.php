@if ($vehicles->isEmpty())
    <div class="card border-0 shadow-sm text-center py-5">
        <i class="bi bi-search display-4 text-muted mb-3 d-block"></i>
        <h2 class="h5">Aucun véhicule ne correspond à vos critères</h2>
        <p class="text-muted">Essayez de modifier vos filtres de recherche.</p>
    </div>
@else
    <div class="row g-4">
        @foreach ($vehicles as $vehicle)
            <div class="col-md-6">
                <div class="card vehicle-card border-0 shadow-sm h-100">
                    <div class="row g-0 h-100">
                        <div class="col-5">
                            @if ($vehicle->main_image)
                                <img src="{{ asset('storage/' . $vehicle->main_image) }}" class="img-fluid rounded-start h-100 object-fit-cover w-100" alt="{{ $vehicle->title }}">
                            @else
                                <div class="bg-secondary bg-opacity-10 h-100 d-flex align-items-center justify-content-center rounded-start">
                                    <i class="bi bi-car-front fs-1 text-secondary"></i>
                                </div>
                            @endif
                        </div>
                        <div class="col-7">
                            <div class="card-body">
                                <span class="badge bg-{{ $vehicle->status->badgeClass() }} mb-2">{{ $vehicle->status->label() }}</span>
                                <h2 class="h6 fw-semibold mb-1">
                                    <a href="{{ route('catalog.show', $vehicle) }}" class="text-decoration-none text-dark">{{ $vehicle->title }}</a>
                                </h2>
                                <p class="text-muted small mb-2">{{ $vehicle->brand?->name }} · {{ $vehicle->model }} ({{ $vehicle->year }})</p>
                                <p class="text-muted small mb-2"><i class="bi bi-geo-alt"></i> {{ $vehicle->city }}</p>
                                <div class="fw-bold text-primary">{{ number_format($vehicle->price_per_day, 2, ',', ' ') }} € / jour</div>
                                <a href="{{ route('catalog.show', $vehicle) }}" class="btn btn-sm btn-outline-primary mt-2">Voir détails</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="d-flex justify-content-center mt-4">{{ $vehicles->links('pagination::bootstrap-5') }}</div>
@endif
