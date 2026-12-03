<?php

namespace Database\Seeders;

use App\Models\Era;
use App\Models\Item;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ItemImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::firstOrCreate(['id' => 1]);
        foreach (config('jnjm.owner_emails') as $email) {
            User::firstOrCreate(['email' => $email], [
                'name' => Str::before($email, '@'), 'password' => Hash::make(Str::random(64)),
            ]);
        }
        $era = Era::firstOrCreate(['name' => 'BOTH SIDES']);
        $files = glob(public_path('assets/catalog/*.webp'));
        sort($files, SORT_NATURAL);
        foreach ($files as $file) {
            $filename = basename($file);
            $storedName = 'seed-'.substr(hash('sha256', $filename), 0, 24).'-hq.webp';
            $image = '/storage/items/'.$storedName;
            if (! Storage::disk('public')->exists('items/'.$storedName)) {
                app(ItemImages::class)->store($file, $storedName);
            }
            $member = str_starts_with($filename, 'JAEMIN') ? 'Jaemin' : (str_starts_with($filename, 'JENO') ? 'Jeno' : 'NCT JNJM');
            Item::withTrashed()->firstOrCreate(['image' => $image], [
                'title' => pathinfo($filename, PATHINFO_FILENAME), 'era_id' => $era->id, 'member' => $member,
                'category' => 'Photocard', 'benefit' => 'Album',
                'description' => 'BOTH SIDES album photocard · '.$member.'. From the JNJM Folder archive.',
            ]);
        }
    }
}
