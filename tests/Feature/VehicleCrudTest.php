<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $otherClient;

    private Brand $brand;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->client = User::factory()->create(['role' => UserRole::Client, 'email_verified_at' => now()]);
        $this->otherClient = User::factory()->create(['role' => UserRole::Client, 'email_verified_at' => now()]);
        $this->brand = Brand::factory()->create();
        $this->category = Category::factory()->create();
    }

    public function test_client_can_create_vehicle_with_photos(): void
    {
        $file = UploadedFile::fake()->create('main.jpg', 100, 'image/jpeg');

        $vehicle = app(\App\Services\VehicleService::class)->create(
            [
                'title' => 'Toyota Corolla 2022',
                'brand_id' => $this->brand->id,
                'category_id' => $this->category->id,
                'description' => str_repeat('Description détaillée du véhicule. ', 3),
                'model' => 'Corolla',
                'year' => 2022,
                'color' => 'Blanc',
                'plate_number' => 'KIN-ABC-123',
                'price_per_day' => 45,
                'deposit_amount' => 200,
                'city' => 'Kinshasa',
                'seats' => 5,
                'mileage' => 35000,
                'fuel_type' => 'essence',
                'transmission' => 'automatique',
                'is_available' => true,
            ],
            $this->client,
            $file,
            []
        );

        $this->assertSame('KIN-ABC-123', $vehicle->plate_number);
        $this->assertSame($this->client->id, $vehicle->user_id);
        Storage::disk('public')->assertExists($vehicle->main_image);
        $this->assertDatabaseHas('vehicles', ['plate_number' => 'KIN-ABC-123']);
    }

    public function test_client_cannot_update_other_users_vehicle(): void
    {
        $vehicle = Vehicle::factory()->create(['user_id' => $this->otherClient->id]);

        $response = $this->actingAs($this->client)->put(route('vehicles.update', $vehicle), [
            'title' => 'Hack',
            'brand_id' => $this->brand->id,
            'category_id' => $this->category->id,
            'description' => str_repeat('Tentative modification non autorisée. ', 3),
            'model' => $vehicle->model,
            'year' => $vehicle->year,
            'color' => $vehicle->color,
            'plate_number' => $vehicle->plate_number,
            'price_per_day' => 50,
            'deposit_amount' => 100,
            'city' => $vehicle->city,
            'seats' => 5,
            'fuel_type' => 'essence',
            'transmission' => 'manuelle',
            'is_available' => 1,
        ]);

        $response->assertForbidden();
    }

    public function test_client_can_update_and_remove_photo(): void
    {
        $vehicle = Vehicle::factory()->create([
            'user_id' => $this->client->id,
            'brand_id' => $this->brand->id,
            'category_id' => $this->category->id,
            'main_image' => 'vehicles/old.jpg',
        ]);
        Storage::disk('public')->put('vehicles/old.jpg', 'content');

        $photo = VehiclePhoto::create([
            'vehicle_id' => $vehicle->id,
            'path' => 'vehicles/extra.jpg',
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put('vehicles/extra.jpg', 'content');

        $response = $this->actingAs($this->client)->put(route('vehicles.update', $vehicle), [
            'title' => 'Titre mis à jour',
            'brand_id' => $this->brand->id,
            'category_id' => $this->category->id,
            'description' => str_repeat('Description mise à jour du véhicule. ', 3),
            'model' => $vehicle->model,
            'year' => $vehicle->year,
            'color' => $vehicle->color,
            'plate_number' => $vehicle->plate_number,
            'price_per_day' => 55,
            'deposit_amount' => 150,
            'city' => $vehicle->city,
            'seats' => 5,
            'fuel_type' => 'essence',
            'transmission' => 'manuelle',
            'is_available' => 1,
            'main_image' => UploadedFile::fake()->create('new-main.jpg', 100, 'image/jpeg'),
            'remove_photos' => [$photo->id],
        ]);

        $response->assertRedirect(route('vehicles.index'));
        $vehicle->refresh();
        $this->assertSame('Titre mis à jour', $vehicle->title);
        $this->assertDatabaseMissing('vehicle_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertMissing('vehicles/extra.jpg');
    }

    public function test_client_can_delete_own_vehicle(): void
    {
        $vehicle = Vehicle::factory()->create([
            'user_id' => $this->client->id,
            'main_image' => 'vehicles/delete-me.jpg',
        ]);
        Storage::disk('public')->put('vehicles/delete-me.jpg', 'content');

        $response = $this->actingAs($this->client)->delete(route('vehicles.destroy', $vehicle));

        $response->assertRedirect(route('vehicles.index'));
        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
        Storage::disk('public')->assertMissing('vehicles/delete-me.jpg');
    }

    public function test_vehicle_index_supports_search_filter(): void
    {
        Vehicle::factory()->create([
            'user_id' => $this->client->id,
            'brand_id' => $this->brand->id,
            'category_id' => $this->category->id,
            'city' => 'Kinshasa',
            'model' => 'RAV4',
        ]);
        Vehicle::factory()->create([
            'user_id' => $this->client->id,
            'brand_id' => $this->brand->id,
            'category_id' => $this->category->id,
            'city' => 'Lubumbashi',
            'model' => 'Hilux',
        ]);

        $response = $this->actingAs($this->client)->get(route('vehicles.index', ['city' => 'Kinshasa']));

        $response->assertOk();
        $response->assertSee('RAV4');
        $response->assertDontSee('Hilux');
    }
}
