<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Berline', 'icon' => 'car-front', 'description' => 'Véhicules berlines confortables'],
            ['name' => 'SUV', 'icon' => 'truck', 'description' => 'Véhicules tout-terrain'],
            ['name' => 'Citadine', 'icon' => 'car-front-fill', 'description' => 'Petites voitures urbaines'],
            ['name' => 'Utilitaire', 'icon' => 'truck-front', 'description' => 'Véhicules utilitaires'],
            ['name' => 'Luxe', 'icon' => 'gem', 'description' => 'Véhicules haut de gamme'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'icon' => $cat['icon'],
                    'is_active' => true,
                ]
            );
        }
    }
}
