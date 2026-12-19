<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    private const DISK = 'public';

    /**
     * Store an uploaded image inside storage/app/public/uploads/{folder}
     * and return its public URL path (/uploads/...).
     */
    public function uploadImage(UploadedFile $file, string $folder): string
    {
        $cleanFolder = trim($folder, '/');
        $extension = $file->getClientOriginalExtension() ?: 'png';
        $filename = 'img_' . now()->getTimestampMs() . '_' . Str::lower(Str::random(10)) . '.' . $extension;

        $path = $file->storeAs("uploads/{$cleanFolder}", $filename, self::DISK);

        return '/' . ltrim($path, '/');
    }

    /**
     * Delete a previously uploaded local file if it lives under /uploads/ or /storage/uploads/.
     */
    public function deleteImage(?string $imagePath): void
    {
        if (! $imagePath) {
            return;
        }

        if (str_starts_with($imagePath, '/uploads/')) {
            $relativePath = ltrim($imagePath, '/');
        } elseif (str_starts_with($imagePath, '/storage/uploads/')) {
            $relativePath = Str::after($imagePath, '/storage/');
        } else {
            return;
        }

        if (Storage::disk(self::DISK)->exists($relativePath)) {
            Storage::disk(self::DISK)->delete($relativePath);
        }
    }
}
