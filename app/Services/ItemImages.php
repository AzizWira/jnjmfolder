<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemDraft;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ItemImages
{
    public function store(string $sourcePath, ?string $filename = null): string
    {
        $source = $this->decode($sourcePath);
        $scale = min(1, 2400 / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $optimized = imagecreatetruecolor($width, $height);
        imagealphablending($optimized, false);
        imagesavealpha($optimized, true);
        imagefill($optimized, 0, 0, imagecolorallocatealpha($optimized, 0, 0, 0, 127));
        try {
            imagecopyresampled($optimized, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
            $bytes = $this->encode($optimized, 'webp', 92);
        } finally {
            imagedestroy($source);
            imagedestroy($optimized);
        }
        $info = getimagesize($sourcePath);
        if ($scale === 1 && ($info['mime'] ?? '') === 'image/webp') {
            $bytes = file_get_contents($sourcePath);
        }
        $filename ??= Str::uuid().'.webp';
        if (! preg_match('/^[a-zA-Z0-9_-]+\.webp$/D', $filename)) {
            throw new RuntimeException('Invalid image filename.');
        }
        $path = 'items/'.$filename;
        app(UploadStorage::class)->put($path, $bytes);

        return '/storage/'.$path;
    }

    public function jpeg(string $image): string
    {
        $source = $this->decode($this->resolve($image));
        $canvas = imagecreatetruecolor(imagesx($source), imagesy($source));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        try {
            imagecopy($canvas, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));

            return $this->encode($canvas, 'jpeg', 92);
        } finally {
            imagedestroy($source);
            imagedestroy($canvas);
        }
    }

    public function deleteIfUnused(?string $image): bool
    {
        $path = $this->storagePath($image);
        if (! $path || Item::withTrashed()->where('image', $image)->exists() || ItemDraft::where('image', $image)->exists()) {
            return false;
        }

        return Storage::disk('public')->delete($path);
    }

    public function resolve(string $image): string
    {
        $path = $this->storagePath($image);
        if ($path) {
            abort_unless(Storage::disk('public')->exists($path), 404);

            return Storage::disk('public')->path($path);
        }
        $prefix = '/assets/catalog/';
        $filename = rawurldecode(substr($image, strlen($prefix)));
        abort_unless(str_starts_with($image, $prefix) && $filename === basename($filename) && ! str_contains($filename, '\\'), 404);
        $path = public_path('assets/catalog/'.$filename);
        abort_unless(is_file($path), 404);

        return $path;
    }

    private function storagePath(?string $image): ?string
    {
        $prefix = '/storage/items/';
        if (! str_starts_with($image ?? '', $prefix)) {
            return null;
        }
        $filename = rawurldecode(substr($image, strlen($prefix)));
        if (! $filename || $filename !== basename($filename) || str_contains($filename, '\\') || in_array($filename, ['.', '..'])) {
            return null;
        }

        return 'items/'.$filename;
    }

    private function decode(string $path): GdImage
    {
        $info = @getimagesize($path);
        if (! $info || $info[0] * $info[1] > 16000000) {
            throw ValidationException::withMessages(['photo' => 'The image could not be read or exceeds 16 megapixels.']);
        }
        $image = @imagecreatefromstring(file_get_contents($path));
        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'The image could not be processed. Use a valid JPG, PNG, or WebP file.']);
        }
        $orientation = 1;
        if (($info['mime'] ?? '') === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $orientation = (int) ($exif['Orientation'] ?? 1);
        }
        if (in_array($orientation, [2, 5, 7])) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        if ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }
        $angle = match ($orientation) {
            3 => 180, 5, 6 => -90, 7, 8 => 90, default => 0
        };
        if ($angle) {
            $rotated = imagerotate($image, $angle, 0);
            imagedestroy($image);
            $image = $rotated;
        }

        return $image;
    }

    private function encode(GdImage $image, string $format, int $quality): string
    {
        ob_start();
        try {
            $success = $format === 'webp' ? imagewebp($image, null, $quality) : imagejpeg($image, null, $quality);
            $bytes = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $success || $bytes === '') {
            throw new RuntimeException('The image conversion failed.');
        }

        return $bytes;
    }
}
