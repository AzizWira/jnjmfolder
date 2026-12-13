<?php

namespace Tests\Feature;

use App\Models\CollectionState;
use App\Models\Era;
use App\Models\Item;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ItemImages;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemImagesTest extends TestCase
{
    use DatabaseMigrations;

    private function data(): array
    {
        $era = Era::firstOrCreate(['name' => 'BOTH SIDES']);

        return ['title' => 'A little card', 'era_id' => $era->id, 'member' => 'Jeno', 'category' => 'Photocard', 'benefit' => 'Album'];
    }

    public function test_upload_is_resized_webp_and_internal_jpeg_conversion_does_not_expose_download(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $this->post('/owner/items', $this->data() + ['photo' => UploadedFile::fake()->image('large.png', 2000, 3000)])->assertRedirect('/owner/items');
        $item = Item::firstOrFail();
        $this->assertStringEndsWith('.webp', $item->image);
        $file = app(ItemImages::class)->resolve($item->image);
        $info = getimagesize($file);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame(2400, max($info[0], $info[1]));
        $before = Storage::disk('public')->allFiles('items');
        $jpeg = app(ItemImages::class)->jpeg($item->image);
        $this->assertSame('image/jpeg', getimagesizefromstring($jpeg)['mime']);
        $this->get('/items/'.$item->id.'/download')->assertNotFound();
        $this->assertSame($before, Storage::disk('public')->allFiles('items'));
    }

    public function test_replacing_image_removes_previous_file_but_archiving_keeps_current_file_until_permanent_delete(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['email' => config('jnjm.owner_email')]);
        $this->actingAs($owner);
        $data = $this->data();
        $this->post('/owner/items', $data + ['photo' => UploadedFile::fake()->image('first.png')])->assertRedirect();
        $item = Item::firstOrFail();
        $oldPath = substr($item->image, 9);
        $this->put('/owner/items/'.$item->id, $data + ['photo' => UploadedFile::fake()->image('replacement.jpg')])->assertRedirect();
        $newPath = substr($item->fresh()->image, 9);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
        CollectionState::create(['item_id' => $item->id, 'user_id' => $owner->id, 'status' => 'have']);
        $this->delete('/owner/items/'.$item->id)->assertRedirect();
        Storage::disk('public')->assertExists($newPath);
        $this->delete('/owner/items/'.$item->id.'/permanent')->assertRedirect();
        Storage::disk('public')->assertMissing($newPath);
        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseMissing('collection_states', ['item_id' => $item->id]);
    }

    public function test_existing_webp_within_size_limit_is_preserved_byte_for_byte(): void
    {
        Storage::fake('public');
        $source = UploadedFile::fake()->image('source.png', 100, 150);
        $image = imagecreatefrompng($source->getPathname());
        $path = Storage::disk('public')->path('original.webp');
        imagewebp($image, $path, 95);
        imagedestroy($image);
        $stored = app(ItemImages::class)->store($path);
        $this->assertSame(file_get_contents($path), file_get_contents(app(ItemImages::class)->resolve($stored)));
    }

    public function test_shared_images_are_retained_until_last_reference_is_removed_and_rollback_keeps_old_image(): void
    {
        Storage::fake('public');
        $images = app(ItemImages::class);
        $upload = UploadedFile::fake()->image('shared.png');
        $image = $images->store($upload->getPathname());
        $first = Item::create($this->data() + ['image' => $image]);
        $second = Item::create($this->data() + ['image' => $image]);
        $first->forceDelete();
        Storage::disk('public')->assertExists(substr($image, 9));
        DB::beginTransaction();
        $second->update(['image' => '/storage/items/reverted.webp']);
        DB::rollBack();
        Storage::disk('public')->assertExists(substr($image, 9));
        $this->assertSame($image, $second->fresh()->image);
        $second->refresh()->forceDelete();
        Storage::disk('public')->assertMissing(substr($image, 9));
    }

    public function test_legacy_images_can_download_and_only_owner_can_delete_permanently(): void
    {
        Storage::fake('public');
        $legacy = UploadedFile::fake()->image('legacy.png');
        $path = $legacy->store('items', 'public');
        $item = Item::create($this->data() + ['image' => '/storage/'.$path]);
        $jpeg = app(ItemImages::class)->jpeg($item->image);
        $this->assertSame('image/jpeg', getimagesizefromstring($jpeg)['mime']);
        $item->delete();
        $this->actingAs(User::factory()->create())->delete('/owner/items/'.$item->id.'/permanent')->assertForbidden();
        Storage::disk('public')->assertExists($path);
        $item->forceDelete();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_detail_navigation_contains_all_filtered_results_across_pages(): void
    {
        SiteSetting::create(['id' => 1]);
        for ($index = 0; $index < 50; $index++) {
            Item::create($this->data() + ['image' => '/storage/items/card-'.$index.'.webp']);
        }
        Item::create(array_replace($this->data(), ['member' => 'Jaemin', 'image' => '/storage/items/jaemin.webp']));
        $this->get('/gallery?member=Jeno')->assertOk()->assertViewHas('navigationIds', fn ($ids) => $ids->count() === 50 && $ids->unique()->count() === 50);
    }

    public function test_prune_only_removes_unreferenced_item_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('items/orphan.webp', 'orphan');
        touch(Storage::disk('public')->path('items/orphan.webp'), now()->subHours(2)->timestamp);
        Storage::disk('public')->put('items/pending.webp', 'upload in progress');
        Storage::disk('public')->put('items/kept.webp', 'kept');
        Storage::disk('public')->put('music/track.mp3', 'audio');
        Item::create($this->data() + ['image' => '/storage/items/kept.webp']);
        $this->artisan('images:prune')->assertSuccessful();
        Storage::disk('public')->assertMissing('items/orphan.webp');
        Storage::disk('public')->assertExists('items/pending.webp');
        Storage::disk('public')->assertExists('items/kept.webp');
        Storage::disk('public')->assertExists('music/track.mp3');
    }
}
