@extends('layouts.dashboard')

@section('title', 'Paramètres')

@section('content')
<h1 class="h3 mb-4">Paramètres système</h1>

<form action="{{ route('admin.settings.update') }}" method="POST">
    @csrf @method('PATCH')

    @foreach ($settings as $group => $items)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold text-capitalize">{{ str_replace('_', ' ', $group) }}</div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($items as $setting)
                        <div class="col-md-6">
                            <label class="form-label">{{ $setting->label ?? $setting->key }}</label>
                            @if ($setting->type === 'boolean')
                                <select name="settings[{{ $setting->key }}]" class="form-select">
                                    <option value="1" @selected($setting->value === '1')>Activé</option>
                                    <option value="0" @selected($setting->value === '0')>Désactivé</option>
                                </select>
                            @else
                                <input type="text" name="settings[{{ $setting->key }}]" class="form-control" value="{{ $setting->value }}">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach

    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Enregistrer les paramètres</button>
</form>
@endsection
