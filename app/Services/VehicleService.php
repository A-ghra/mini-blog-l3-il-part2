<?php

namespace App\Services;

use App\Enums\VehicleStatus;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class VehicleService
{
    public function __construct(private FileUploadService $uploadService) {}

    public function paginateForOwner(User $user, array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return $user->vehicles()
            ->with(['brand', 'category'])
            ->filter($filters)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateAll(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Vehicle::with(['brand', 'category', 'owner'])
            ->filter($filters)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function ownerStats(User $user): array
    {
        $vehicles = $user->vehicles();

        $revenue = $user->reservationsAsOwner()
            ->whereIn('status', ['deposit_paid', 'confirmed', 'active', 'completed'])
            ->sum('total_amount');

        return [
            'total' => (clone $vehicles)->count(),
            'available' => (clone $vehicles)->where('is_available', true)->where('status', VehicleStatus::Available)->count(),
            'rented' => (clone $vehicles)->where('status', VehicleStatus::Rented)->count(),
            'revenue' => $revenue,
        ];
    }

    public function create(array $data, User $owner, ?UploadedFile $mainImage, array $additionalImages = []): Vehicle
    {
        $data['user_id'] = (! empty($data['user_id']) && $owner->isAdmin())
            ? (int) $data['user_id']
            : $owner->id;
        $data['slug'] = $this->generateUniqueSlug($data['title']);
        $data['status'] = $data['status'] ?? VehicleStatus::Available;
        $data['is_available'] = $data['is_available'] ?? true;

        if ($mainImage) {
            $data['main_image'] = $this->uploadService->uploadVehicleImage($mainImage);
        }

        unset($data['photos']);

        $vehicle = Vehicle::create($data);
        $this->storeAdditionalPhotos($vehicle, $additionalImages);

        return $vehicle->load(['brand', 'category', 'photos']);
    }

    public function update(
        Vehicle $vehicle,
        array $data,
        ?UploadedFile $mainImage = null,
        array $additionalImages = [],
        array $removePhotoIds = []
    ): Vehicle {
        if ($mainImage) {
            $this->uploadService->delete($vehicle->main_image);
            $data['main_image'] = $this->uploadService->uploadVehicleImage($mainImage);
        }

        unset($data['photos'], $data['remove_photos']);

        if (isset($data['title']) && $data['title'] !== $vehicle->title) {
            $data['slug'] = $this->generateUniqueSlug($data['title'], $vehicle->id);
        }

        $vehicle->update($data);
        $this->removePhotos($vehicle, $removePhotoIds);
        $this->storeAdditionalPhotos($vehicle, $additionalImages);

        return $vehicle->fresh(['brand', 'category', 'photos']);
    }

    public function delete(Vehicle $vehicle): void
    {
        $this->uploadService->delete($vehicle->main_image);

        foreach ($vehicle->photos as $photo) {
            $this->uploadService->delete($photo->path);
        }

        $vehicle->delete();
    }

    public function deletePhoto(Vehicle $vehicle, VehiclePhoto $photo): void
    {
        if ($photo->vehicle_id !== $vehicle->id) {
            abort(404);
        }

        $this->uploadService->delete($photo->path);
        $photo->delete();
    }

    private function storeAdditionalPhotos(Vehicle $vehicle, array $files): void
    {
        $sortOrder = (int) $vehicle->photos()->max('sort_order');

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $sortOrder++;
            $vehicle->photos()->create([
                'path' => $this->uploadService->uploadVehicleImage($file),
                'sort_order' => $sortOrder,
            ]);
        }
    }

    private function removePhotos(Vehicle $vehicle, array $photoIds): void
    {
        if ($photoIds === []) {
            return;
        }

        $vehicle->photos()->whereIn('id', $photoIds)->each(function (VehiclePhoto $photo) {
            $this->uploadService->delete($photo->path);
            $photo->delete();
        });
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (Vehicle::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.Str::random(6);
            $counter++;
            if ($counter > 10) {
                break;
            }
        }

        return $slug;
    }
}
