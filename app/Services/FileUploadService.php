<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    private const ALLOWED_IMAGES = ['jpg', 'jpeg', 'png', 'webp'];
    private const ALLOWED_DOCS = ['pdf', 'jpg', 'jpeg', 'png'];
    private const MAX_IMAGE_SIZE = 5120; // KB
    private const MAX_DOC_SIZE = 10240; // KB

    public function uploadVehicleImage(UploadedFile $file): string
    {
        $this->validate($file, self::ALLOWED_IMAGES, self::MAX_IMAGE_SIZE);

        return $file->store('vehicles', 'public');
    }

    public function uploadDocument(UploadedFile $file, string $folder): string
    {
        $this->validate($file, self::ALLOWED_DOCS, self::MAX_DOC_SIZE);

        return $file->store($folder, 'public');
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function validate(UploadedFile $file, array $extensions, int $maxKb): void
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, $extensions, true)) {
            throw new \InvalidArgumentException('Extension de fichier non autorisée.');
        }

        if ($file->getSize() > $maxKb * 1024) {
            throw new \InvalidArgumentException('Fichier trop volumineux.');
        }

        if (! in_array($file->getMimeType(), $this->allowedMimes($extensions), true)) {
            throw new \InvalidArgumentException('Type MIME non autorisé.');
        }
    }

    private function allowedMimes(array $extensions): array
    {
        $map = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
        ];

        return array_values(array_intersect_key($map, array_flip($extensions)));
    }
}
