<?php

namespace App\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToRetrieveMetadata;
use RuntimeException;

class UploadStorage
{
    public const FULL_MESSAGE = 'Your website storage is full. Please delete unused images or contact WhatsApp at 081215750925.';

    public function put(string $path, mixed $contents, ?int $size = null): void
    {
        $size ??= strlen($contents);
        try {
            Cache::lock('jnjm-public-storage-write', 60)->block(15, function () use ($path, $contents, $size) {
                $disk = Storage::disk('public');
                $used = $this->usedBytes();
                $replaced = $disk->exists($path) ? $disk->size($path) : 0;
                if ($used - $replaced + $size > config('jnjm.storage_limit_bytes')) {
                    throw ValidationException::withMessages(['storage' => self::FULL_MESSAGE]);
                }
                if (! $disk->put($path, $contents)) {
                    throw new RuntimeException('The file could not be saved. Please try again.');
                }
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['storage' => 'Another upload is being processed. Please try again shortly.']);
        }
    }

    public function storeAudio(UploadedFile $file): string
    {
        $path = $file->hashName('music');
        $stream = fopen($file->getPathname(), 'rb');
        try {
            $this->put($path, $stream, $file->getSize());
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $path;
    }

    public function usedBytes(): int
    {
        $disk = Storage::disk('public');
        $used = 0;
        foreach ($disk->allFiles() as $path) {
            try {
                $used += $disk->size($path);
            } catch (UnableToRetrieveMetadata) {
                // A concurrent image deletion can remove a file while it is being counted.
                continue;
            }
        }

        return $used;
    }
}
