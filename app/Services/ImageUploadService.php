<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImageUploadService
{
    private const RASTER_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function store(UploadedFile $file, string $directory, bool $allowIco = false): string
    {
        $realPath = $file->getRealPath();
        $mime = $realPath ? (mime_content_type($realPath) ?: '') : '';

        if ($allowIco && in_array($mime, ['image/x-icon', 'image/vnd.microsoft.icon'], true)) {
            $ext = 'ico';
        } elseif (isset(self::RASTER_MIMES[$mime]) && $realPath && @getimagesize($realPath) !== false) {
            $ext = self::RASTER_MIMES[$mime];
        } else {
            throw ValidationException::withMessages([
                'image' => 'Invalid or unsupported image file. Allowed formats: JPEG, PNG, WebP' . ($allowIco ? ', ICO.' : '.'),
            ]);
        }

        $filename = Str::uuid()->toString() . '.' . $ext;
        $path = trim($directory, '/') . '/' . $filename;

        Storage::disk('public')->putFileAs(trim($directory, '/'), $file, $filename);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
