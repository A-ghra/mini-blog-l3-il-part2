<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::where('email', 'client@exemple.com')->first();

        if (! $client) {
            return;
        }

        $vehicles = [
            ['plate' => 'KIN-DEMO-001', 'title' => 'Toyota Corolla 2022', 'model' => 'Corolla', 'brand' => 'Toyota', 'category' => 'Berline', 'price' => 35, 'deposit' => 100],
            ['plate' => 'KIN-DEMO-002', 'title' => 'Honda CR-V 2023', 'model' => 'CR-V', 'brand' => 'Honda', 'category' => 'SUV', 'price' => 55, 'deposit' => 150],
            ['plate' => 'KIN-DEMO-003', 'title' => 'Mercedes Classe C', 'model' => 'Classe C', 'brand' => 'Mercedes', 'category' => 'Luxe', 'price' => 80, 'deposit' => 250],
            ['plate' => 'KIN-DEMO-004', 'title' => 'Hyundai i10', 'model' => 'i10', 'brand' => 'Hyundai', 'category' => 'Citadine', 'price' => 25, 'deposit' => 75],
            ['plate' => 'KIN-DEMO-005', 'title' => 'Ford Transit', 'model' => 'Transit', 'brand' => 'Ford', 'category' => 'Utilitaire', 'price' => 60, 'deposit' => 200],
        ];

        foreach ($vehicles as $v) {
            $brand = Brand::where('name', $v['brand'])->first();
            $category = Category::where('name', $v['category'])->first();

            if (! $brand || ! $category) {
                continue;
            }

            Vehicle::updateOrCreate(
                ['plate_number' => $v['plate']],
                [
                    'user_id' => $client->id,
                    'brand_id' => $brand->id,
                    'category_id' => $category->id,
                    'title' => $v['title'],
                    'slug' => Str::slug($v['title']),
                    'description' => 'Véhicule en excellent état, entretien régulier, idéal pour la location entre particuliers.',
                    'model' => $v['model'],
                    'year' => 2022,
                    'color' => 'Blanc',
                    'price_per_day' => $v['price'],
                    'deposit_amount' => $v['deposit'],
                    'city' => 'Kinshasa',
                    'status' => 'available',
                    'seats' => 5,
                    'fuel_type' => 'essence',
                    'transmission' => 'automatique',
                ]
            );
        }
    }
}
