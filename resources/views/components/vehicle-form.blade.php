@props([
    'vehicle' => null,
    'brands',
    'categories',
    'owners' => null,
    'action',
    'method' => 'POST',
])

<form action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="row g-3">
        @if ($owners)
            <div class="col-md-6">
                <label for="user_id" class="form-label">Propriétaire <span class="text-danger">*</span></label>
                <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                    <option value="">Sélectionner…</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}" @selected(old('user_id', $vehicle?->user_id) == $owner->id)>{{ $owner->name }} ({{ $owner->email }})</option>
                    @endforeach
                </select>
                @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endif

        <div class="col-md-{{ $owners ? '6' : '8' }}">
            <label for="title" class="form-label">Titre de l'annonce <span class="text-danger">*</span></label>
            <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $vehicle?->title) }}" required>
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="main_image" class="form-label">Photo principale @if (! $vehicle)<span class="text-danger">*</span>@endif</label>
            @if ($vehicle?->main_image)
                <div class="mb-2">
                    <img src="{{ asset('storage/' . $vehicle->main_image) }}" alt="Photo actuelle" class="rounded img-thumbnail" style="max-height: 100px;">
                </div>
            @endif
            <input type="file" name="main_image" id="main_image" class="form-control @error('main_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" @if(! $vehicle) required @endif data-image-preview="mainImagePreview">
            <img id="mainImagePreview" src="#" alt="Aperçu" class="img-preview mt-2 rounded d-none" style="max-height: 120px;">
            @error('main_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <label for="photos" class="form-label">Photos supplémentaires</label>
            <input type="file" name="photos[]" id="photos" class="form-control @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" multiple>
            <div class="form-text">JPG, PNG ou WebP — max 5 Mo par fichier, 10 photos maximum.</div>
            @error('photos')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @error('photos.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        @if ($vehicle && $vehicle->photos->isNotEmpty())
            <div class="col-12">
                <label class="form-label">Photos existantes</label>
                <div class="row g-2">
                    @foreach ($vehicle->photos as $photo)
                        <div class="col-6 col-md-3">
                            <div class="position-relative border rounded overflow-hidden">
                                <img src="{{ asset('storage/' . $photo->path) }}" alt="Photo véhicule" class="w-100 object-fit-cover" style="height: 100px;">
                                <div class="form-check position-absolute bottom-0 start-0 m-1 bg-white bg-opacity-75 rounded px-2">
                                    <input class="form-check-input" type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" id="remove_photo_{{ $photo->id }}">
                                    <label class="form-check-label small" for="remove_photo_{{ $photo->id }}">Supprimer</label>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="col-md-6">
            <label for="brand_id" class="form-label">Marque <span class="text-danger">*</span></label>
            <select name="brand_id" id="brand_id" class="form-select @error('brand_id') is-invalid @enderror" required>
                <option value="">Sélectionner…</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected(old('brand_id', $vehicle?->brand_id) == $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
            @error('brand_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="category_id" class="form-label">Catégorie <span class="text-danger">*</span></label>
            <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                <option value="">Sélectionner…</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $vehicle?->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
            <textarea name="description" id="description" rows="4" class="form-control @error('description') is-invalid @enderror" required minlength="30">{{ old('description', $vehicle?->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="model" class="form-label">Modèle <span class="text-danger">*</span></label>
            <input type="text" name="model" id="model" class="form-control @error('model') is-invalid @enderror" value="{{ old('model', $vehicle?->model) }}" required>
            @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="year" class="form-label">Année <span class="text-danger">*</span></label>
            <input type="number" name="year" id="year" class="form-control @error('year') is-invalid @enderror" value="{{ old('year', $vehicle?->year) }}" min="1990" max="{{ date('Y') + 1 }}" required>
            @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="color" class="form-label">Couleur <span class="text-danger">*</span></label>
            <input type="text" name="color" id="color" class="form-control @error('color') is-invalid @enderror" value="{{ old('color', $vehicle?->color) }}" required>
            @error('color')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="plate_number" class="form-label">Immatriculation <span class="text-danger">*</span></label>
            <input type="text" name="plate_number" id="plate_number" class="form-control @error('plate_number') is-invalid @enderror" value="{{ old('plate_number', $vehicle?->plate_number) }}" required>
            @error('plate_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="city" class="form-label">Ville <span class="text-danger">*</span></label>
            <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $vehicle?->city) }}" required>
            @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="mileage" class="form-label">Kilométrage</label>
            <input type="number" name="mileage" id="mileage" class="form-control @error('mileage') is-invalid @enderror" value="{{ old('mileage', $vehicle?->mileage) }}" min="0">
            @error('mileage')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="seats" class="form-label">Places <span class="text-danger">*</span></label>
            <input type="number" name="seats" id="seats" class="form-control @error('seats') is-invalid @enderror" value="{{ old('seats', $vehicle?->seats ?? 5) }}" min="1" max="50" required>
            @error('seats')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="fuel_type" class="form-label">Carburant <span class="text-danger">*</span></label>
            <select name="fuel_type" id="fuel_type" class="form-select @error('fuel_type') is-invalid @enderror" required>
                @foreach (['essence' => 'Essence', 'diesel' => 'Diesel', 'electrique' => 'Électrique', 'hybride' => 'Hybride'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('fuel_type', $vehicle?->fuel_type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('fuel_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="transmission" class="form-label">Transmission <span class="text-danger">*</span></label>
            <select name="transmission" id="transmission" class="form-select @error('transmission') is-invalid @enderror" required>
                <option value="manuelle" @selected(old('transmission', $vehicle?->transmission) === 'manuelle')>Manuelle</option>
                <option value="automatique" @selected(old('transmission', $vehicle?->transmission) === 'automatique')>Automatique</option>
            </select>
            @error('transmission')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="price_per_day" class="form-label">Prix / jour (CDF) <span class="text-danger">*</span></label>
            <input type="number" name="price_per_day" id="price_per_day" class="form-control @error('price_per_day') is-invalid @enderror" value="{{ old('price_per_day', $vehicle?->price_per_day) }}" min="1" step="0.01" required>
            @error('price_per_day')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="deposit_amount" class="form-label">Caution (CDF) <span class="text-danger">*</span></label>
            <input type="number" name="deposit_amount" id="deposit_amount" class="form-control @error('deposit_amount') is-invalid @enderror" value="{{ old('deposit_amount', $vehicle?->deposit_amount) }}" min="0" step="0.01" required>
            @error('deposit_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="is_available" class="form-label">Disponibilité</label>
            <select name="is_available" id="is_available" class="form-select @error('is_available') is-invalid @enderror">
                <option value="1" @selected(old('is_available', $vehicle?->is_available ?? true))>Disponible à la location</option>
                <option value="0" @selected(old('is_available', $vehicle?->is_available ?? true) == false)>Indisponible</option>
            </select>
            @error('is_available')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        @if ($vehicle && auth()->user()?->isAdmin())
            <div class="col-md-4">
                <label for="status" class="form-label">Statut</label>
                <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
                    @foreach (\App\Enums\VehicleStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $vehicle->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endif
    </div>

    <div class="d-flex gap-2 mt-4">
        {{ $slot }}
    </div>
</form>
