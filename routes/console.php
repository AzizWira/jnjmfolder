<?php

use App\Services\ItemImages;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('images:prune', function () {
    $removed = 0;
    $images = app(ItemImages::class);
    $disk = Storage::disk('public');
    $cutoff = now()->subHour()->timestamp;
    foreach ($disk->allFiles('items') as $path) {
        if ($disk->lastModified($path) > $cutoff) {
            continue;
        }
        if ($images->deleteIfUnused('/storage/'.$path)) {
            $removed++;
        }
    }
    $this->info('Unused image files removed: '.$removed);
})->purpose('Remove item image files that have no active or archived item reference');
