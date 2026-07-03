<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'brand_id', 'category_id', 'title', 'slug', 'description',
        'model', 'year', 'color', 'plate_number', 'price_per_day', 'deposit_amount',
        'city', 'latitude', 'longitude', 'status', 'is_available', 'main_image',
        'images', 'features', 'seats', 'mileage', 'fuel_type', 'transmission',
    ];

    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'price_per_day' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'images' => 'array',
            'features' => 'array',
            'is_available' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VehiclePhoto::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', VehicleStatus::Available)->where('is_available', true);
    }

    public function scopeFilter($query, array $filters)
    {
        return $query
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('model', 'like', "%{$s}%")
                    ->orWhere('city', 'like', "%{$s}%")
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$s}%"));
            }))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['brand_id'] ?? null, fn ($q, $id) => $q->where('brand_id', $id))
            ->when($filters['city'] ?? null, fn ($q, $city) => $q->where('city', 'like', "%{$city}%"))
            ->when($filters['min_price'] ?? null, fn ($q, $p) => $q->where('price_per_day', '>=', $p))
            ->when($filters['max_price'] ?? null, fn ($q, $p) => $q->where('price_per_day', '<=', $p))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when(($filters['available'] ?? null) === '1', fn ($q) => $q->where('is_available', true)->available())
            ->when(($filters['available'] ?? null) === '0', fn ($q) => $q->where('is_available', false));
    }
}
