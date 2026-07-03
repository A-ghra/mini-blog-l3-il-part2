<?php

namespace Database\Factories;

use App\Enums\VehicleStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Vehicle> */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'user_id' => User::factory(),
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory(),
            'title' => ucfirst($title),
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('#####'),
            'description' => fake()->paragraph(),
            'model' => fake()->word(),
            'year' => fake()->numberBetween(2015, (int) date('Y')),
            'color' => fake()->safeColorName(),
            'plate_number' => strtoupper(fake()->unique()->bothify('KIN-???-###')),
            'price_per_day' => fake()->randomFloat(2, 20, 150),
            'deposit_amount' => fake()->randomFloat(2, 50, 300),
            'city' => fake()->city(),
            'status' => VehicleStatus::Available,
            'is_available' => true,
            'mileage' => fake()->numberBetween(1000, 150000),
            'seats' => fake()->numberBetween(2, 7),
            'fuel_type' => fake()->randomElement(['essence', 'diesel', 'hybride', 'electrique']),
            'transmission' => fake()->randomElement(['manuelle', 'automatique']),
        ];
    }
}
