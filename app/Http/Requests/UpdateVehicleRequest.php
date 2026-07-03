<?php

namespace App\Http\Requests;

use App\Enums\VehicleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('vehicle'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'brand_id' => ['required', 'exists:brands,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string', 'min:30'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:1980', 'max:'.date('Y')],
            'color' => ['required', 'string', 'max:50'],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles')->ignore($this->route('vehicle'))],
            'price_per_day' => ['required', 'numeric', 'min:1'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'city' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'seats' => ['required', 'integer', 'min:1', 'max:50'],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'fuel_type' => ['required', 'string', Rule::in(['essence', 'diesel', 'electrique', 'hybride'])],
            'transmission' => ['required', 'string', Rule::in(['manuelle', 'automatique'])],
            'is_available' => ['sometimes', 'boolean'],
            'main_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer', 'exists:vehicle_photos,id'],
            'status' => ['nullable', Rule::enum(VehicleStatus::class)],
            'user_id' => ['nullable', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'description.min' => 'La description doit contenir au moins 30 caractères.',
            'plate_number.unique' => 'Cette immatriculation est déjà enregistrée.',
            'price_per_day.min' => 'Le prix journalier doit être supérieur à zéro.',
            'main_image.mimes' => 'La photo principale doit être au format JPG, PNG ou WebP.',
            'photos.*.mimes' => 'Chaque photo doit être au format JPG, PNG ou WebP.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_available')) {
            $this->merge(['is_available' => $this->boolean('is_available')]);
        }
    }
}
