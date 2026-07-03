<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Vehicle::class) ?? false;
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
            'plate_number' => ['required', 'string', 'max:20', 'unique:vehicles,plate_number'],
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
            'main_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'user_id' => [Rule::requiredIf(fn () => $this->user()?->isAdmin()), 'nullable', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est obligatoire.',
            'description.required' => 'La description est obligatoire.',
            'description.min' => 'La description doit contenir au moins 30 caractères.',
            'plate_number.required' => 'L\'immatriculation est obligatoire.',
            'plate_number.unique' => 'Cette immatriculation est déjà enregistrée.',
            'price_per_day.required' => 'Le prix journalier est obligatoire.',
            'price_per_day.min' => 'Le prix journalier doit être supérieur à zéro.',
            'year.min' => 'L\'année doit être supérieure ou égale à 1980.',
            'year.max' => 'L\'année ne peut pas être supérieure à l\'année en cours.',
            'main_image.required' => 'La photo principale est obligatoire.',
            'main_image.mimes' => 'La photo principale doit être au format JPG, PNG ou WebP.',
            'main_image.max' => 'La photo principale ne doit pas dépasser 5 Mo.',
            'photos.*.mimes' => 'Chaque photo doit être au format JPG, PNG ou WebP.',
            'photos.*.max' => 'Chaque photo ne doit pas dépasser 5 Mo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_available' => $this->boolean('is_available', true),
        ]);
    }
}
