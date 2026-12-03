<?php

namespace Tests\Feature;

use App\Models\Era;
use App\Models\Item;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\UploadStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StorageLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_exact_limit_is_accepted_and_one_more_byte_is_rejected(): void
    {
        $this->assertSame(1000000000, config('jnjm.storage_limit_bytes'));
        Storage::fake('public');
        config(['jnjm.storage_limit_bytes' => 100]);
        $storage = app(UploadStorage::class);
        $storage->put('items/existing.webp', str_repeat('a', 90));
        $storage->put('music/track.mp3', str_repeat('b', 10));
        $this->assertSame(100, $storage->usedBytes());
        try {
            $storage->put('items/rejected.webp', 'x');
            $this->fail('An upload over quota must fail.');
        } catch (ValidationException $error) {
            $this->assertSame([UploadStorage::FULL_MESSAGE], $error->errors()['storage']);
        }
        Storage::disk('public')->assertMissing('items/rejected.webp');
        $this->assertSame(100, $storage->usedBytes());
    }

    public function test_overwriting_a_path_only_counts_its_new_size_and_failure_keeps_the_existing_file(): void
    {
        Storage::fake('public');
        config(['jnjm.storage_limit_bytes' => 100]);
        $storage = app(UploadStorage::class);
        $storage->put('items/existing.webp', str_repeat('a', 90));
        $storage->put('items/existing.webp', str_repeat('b', 95));
        $this->assertSame(95, $storage->usedBytes());
        try {
            $storage->put('items/existing.webp', str_repeat('c', 101));
            $this->fail('An overwrite over quota must fail.');
        } catch (ValidationException) {
            $this->assertSame(str_repeat('b', 95), Storage::disk('public')->get('items/existing.webp'));
        }
    }

    public function test_image_upload_shows_requested_warning_without_creating_an_item_or_file(): void
    {
        Storage::fake('public');
        config(['jnjm.storage_limit_bytes' => 0]);
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $era = Era::create(['name' => 'BOTH SIDES']);
        $this->from('/owner/items/create')->post('/owner/items', [
            'title' => 'Over quota', 'member' => 'Jeno', 'era_id' => $era->id,
            'category' => 'Photocard', 'benefit' => 'Album', 'photo' => UploadedFile::fake()->image('card.png'),
        ])->assertRedirect('/owner/items/create')->assertSessionHasErrors(['storage' => UploadStorage::FULL_MESSAGE]);
        $this->assertSame(0, Item::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_audio_uses_the_same_limit_and_preserves_settings_when_rejected(): void
    {
        Storage::fake('public');
        config(['jnjm.storage_limit_bytes' => 0]);
        SiteSetting::create(['id' => 1]);
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $this->from('/owner')->post('/owner/music', [
            'music' => UploadedFile::fake()->create('track.mp3', 20, 'audio/mpeg'), 'music_enabled' => '1',
        ])->assertRedirect('/owner')->assertSessionHasErrors(['storage' => UploadStorage::FULL_MESSAGE]);
        $this->assertNull(SiteSetting::find(1)->music_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
