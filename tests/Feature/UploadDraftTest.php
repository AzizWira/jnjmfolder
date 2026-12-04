<?php

namespace Tests\Feature;

use App\Models\Era;
use App\Models\Item;
use App\Models\ItemDraft;
use App\Models\SiteSetting;
use App\Models\UploadBatch;
use App\Models\User;
use App\Services\UploadStorage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UploadDraftTest extends TestCase
{
    use DatabaseMigrations;

    private string $batch;

    private string $row;

    private array $details;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        SiteSetting::create(['id' => 1]);
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $this->batch = (string) Str::uuid();
        $this->row = (string) Str::uuid();
        $era = Era::create(['name' => 'BOTH SIDES']);
        $this->details = ['batch_title' => 'My upload desk', 'version' => 0, 'position' => 0, 'title' => 'Draft photocard', 'era_id' => $era->id, 'member' => 'Jeno', 'category' => 'Photocard', 'benefit' => 'Album'];
    }

    private function save(array $changes = [], ?string $row = null)
    {
        return $this->post('/owner/drafts/'.$this->batch.'/rows/'.($row ?? $this->row), array_replace($this->details, $changes), ['Accept' => 'application/json']);
    }

    public function test_incomplete_drafts_survive_reload_and_do_not_appear_in_gallery(): void
    {
        $this->save(['title' => null, 'photo' => UploadedFile::fake()->image('square.png', 300, 300)])->assertOk()->assertJsonPath('version', 1);
        $row = ItemDraft::firstOrFail();
        Storage::disk('public')->assertExists(substr($row->image, 9));
        $this->assertStringEndsWith('.webp', $row->image);
        $this->get('/owner/drafts/'.$this->batch)->assertOk()->assertSee('batch-editor')->assertSee('My upload desk');
        $this->assertSame(0, Item::count());
        $this->get('/gallery')->assertDontSee($row->image);
        $this->get('/items/'.$row->id)->assertNotFound();
    }

    public function test_publish_is_all_or_nothing_and_retry_does_not_duplicate_items(): void
    {
        $this->save(['photo' => UploadedFile::fake()->image('card.png')])->assertOk();
        $second = (string) Str::uuid();
        $this->save(['version' => 1, 'position' => 1, 'title' => null], $second)->assertOk();
        $this->postJson('/owner/drafts/'.$this->batch.'/publish', ['version' => 2])->assertUnprocessable()->assertJsonValidationErrors('rows');
        $this->assertSame(0, Item::count());
        $this->assertSame(2, ItemDraft::count());
        $this->save(['version' => 2, 'position' => 1, 'title' => 'Second card', 'photo' => UploadedFile::fake()->image('second.png')], $second)->assertOk();
        $images = ItemDraft::pluck('image');
        $this->postJson('/owner/drafts/'.$this->batch.'/publish', ['version' => 3])->assertOk()->assertJsonPath('count', 2);
        $this->postJson('/owner/drafts/'.$this->batch.'/publish', ['version' => 3])->assertOk()->assertJsonPath('count', 2);
        $this->assertSame(2, Item::count());
        $this->assertSame(0, ItemDraft::count());
        foreach ($images as $image) {
            Storage::disk('public')->assertExists(substr($image, 9));
        }
        $this->get('/gallery')->assertSee('Second card');
        $this->get('/owner/drafts')->assertDontSee('My upload desk');
    }

    public function test_owners_cannot_read_modify_publish_or_delete_another_owners_draft(): void
    {
        $this->save()->assertOk();
        $this->actingAs(User::factory()->create(['email' => 'samocatjj2313@gmail.com']));
        $this->get('/owner/drafts')->assertDontSee('My upload desk');
        $this->get('/owner/drafts/'.$this->batch)->assertNotFound();
        $this->save(['version' => 1])->assertNotFound();
        $this->postJson('/owner/drafts/'.$this->batch.'/publish', ['version' => 1])->assertNotFound();
        $this->deleteJson('/owner/drafts/'.$this->batch.'/rows/'.$this->row, ['version' => 1])->assertNotFound();
        $this->delete('/owner/drafts/'.$this->batch)->assertNotFound();
        $this->actingAs(User::factory()->create());
        $this->get('/owner/items/create')->assertForbidden();
        $this->get('/owner/drafts')->assertForbidden();
        $this->save()->assertForbidden();
    }

    public function test_stale_edit_rejects_changes_and_cleans_its_temporary_upload(): void
    {
        $this->save(['photo' => UploadedFile::fake()->image('original.png')])->assertOk();
        $image = ItemDraft::first()->image;
        $this->save(['photo' => UploadedFile::fake()->image('stale.png'), 'title' => 'Stale overwrite'])->assertConflict();
        $this->assertSame('Draft photocard', ItemDraft::first()->title);
        $this->assertSame([$image], ItemDraft::pluck('image')->all());
        $this->assertCount(1, Storage::disk('public')->allFiles('items'));
        $this->deleteJson('/owner/drafts/'.$this->batch.'/rows/'.$this->row, ['version' => 0])->assertConflict();
        $this->assertSame(1, ItemDraft::count());
    }

    public function test_replacement_and_draft_deletion_clean_images_but_prune_preserves_referenced_drafts(): void
    {
        $this->save(['photo' => UploadedFile::fake()->image('one.png')])->assertOk();
        $old = ItemDraft::first()->image;
        touch(Storage::disk('public')->path(substr($old, 9)), now()->subHours(2)->timestamp);
        $this->artisan('images:prune')->assertSuccessful();
        Storage::disk('public')->assertExists(substr($old, 9));
        $this->save(['version' => 1, 'photo' => UploadedFile::fake()->image('two.png')])->assertOk();
        Storage::disk('public')->assertMissing(substr($old, 9));
        $image = ItemDraft::first()->image;
        $this->delete('/owner/drafts/'.$this->batch)->assertRedirect('/owner/drafts');
        Storage::disk('public')->assertMissing(substr($image, 9));
        $this->assertSame(0, ItemDraft::count());
        $this->assertSame(0, UploadBatch::count());
    }

    public function test_draft_upload_obeys_the_shared_storage_quota(): void
    {
        config(['jnjm.storage_limit_bytes' => 1]);
        $this->save(['photo' => UploadedFile::fake()->image('too-big.png')])->assertUnprocessable()->assertJsonValidationErrors('storage')->assertSee(UploadStorage::FULL_MESSAGE);
        $this->assertSame(0, ItemDraft::count());
        $this->assertCount(0, Storage::disk('public')->allFiles('items'));
    }

    public function test_saving_the_same_row_replaces_it_instead_of_creating_a_duplicate(): void
    {
        $this->save()->assertOk();
        $this->save(['version' => 1, 'title' => 'Revised draft'])->assertOk()->assertJsonPath('version', 2);
        $this->assertSame(1, ItemDraft::count());
        $this->assertSame('Revised draft', ItemDraft::first()->title);
        $this->deleteJson('/owner/drafts/'.$this->batch.'/rows/'.$this->row, ['version' => 2])->assertOk()->assertJsonPath('version', 3);
        $this->assertSame(0, ItemDraft::count());
    }

    public function test_legacy_row_delete_accepts_post_method_override_with_version(): void
    {
        $this->save(['photo' => UploadedFile::fake()->image('legacy.png')])->assertOk();
        $image = ItemDraft::first()->image;
        $this->post('/owner/drafts/'.$this->batch.'/rows/'.$this->row, ['_method' => 'DELETE', 'version' => 1], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('version', 2);
        $this->assertSame(0, ItemDraft::count());
        Storage::disk('public')->assertMissing(substr($image, 9));
    }

    public function test_local_editor_does_not_create_server_drafts_and_upload_staging_can_be_cancelled(): void
    {
        $this->get('/owner/items/create')->assertOk()->assertSee('data-legacy="0"', false)->assertDontSee('data-batch-action="save"', false);
        $this->assertSame(0, UploadBatch::count());
        $revision = (string) Str::uuid();
        $this->postJson('/owner/uploads/'.$this->batch.'/prepare', ['title' => 'Local publish', 'revision' => $revision])->assertOk()->assertJsonPath('version', 1);
        $this->save(['version' => 1, 'temporary' => 1, 'photo' => UploadedFile::fake()->image('staged.png')])->assertOk();
        $image = ItemDraft::first()->image;
        $this->get('/owner/drafts')->assertDontSee('My upload desk');
        $this->assertSame('uploading', UploadBatch::first()->status);
        $this->deleteJson('/owner/uploads/'.$this->batch)->assertOk();
        $this->assertSame(0, UploadBatch::count());
        Storage::disk('public')->assertMissing(substr($image, 9));
    }

    public function test_local_publish_receipt_prevents_retries_from_losing_new_local_changes(): void
    {
        $revision = (string) Str::uuid();
        $this->postJson('/owner/uploads/'.$this->batch.'/prepare', ['title' => 'Local publish', 'revision' => $revision])->assertOk();
        $this->save(['version' => 1, 'temporary' => 1, 'photo' => UploadedFile::fake()->image('publish.png')])->assertOk();
        $image = ItemDraft::first()->image;
        $this->postJson('/owner/drafts/'.$this->batch.'/publish', ['version' => 2])->assertOk();
        $this->postJson('/owner/uploads/'.$this->batch.'/prepare', ['title' => 'Local publish', 'revision' => $revision])->assertOk()->assertJsonPath('published', true);
        $this->postJson('/owner/uploads/'.$this->batch.'/prepare', ['title' => 'Changed local draft', 'revision' => (string) Str::uuid()])->assertConflict();
        $this->deleteJson('/owner/uploads/'.$this->batch)->assertOk();
        $this->assertSame(1, Item::count());
        Storage::disk('public')->assertExists(substr($image, 9));
    }

    public function test_retrying_interrupted_upload_cleans_stale_rows_and_respects_owner_isolation(): void
    {
        $this->postJson('/owner/uploads/'.$this->batch.'/prepare', ['title' => 'Local publish'])->assertOk();
        $this->save(['version' => 1, 'temporary' => 1, 'photo' => UploadedFile::fake()->image('interrupted.png')])->assertOk();
        $image = ItemDraft::first()->image;
        $owner = auth()->user();
        $this->actingAs(User::factory()->create(['email' => 'samocatjj2313@gmail.com']));
        $this->postJson('/owner/uploads/'.$this->batch.'/prepare', ['title' => 'Other owner'])->assertNotFound();
        $this->deleteJson('/owner/uploads/'.$this->batch)->assertOk();
        $this->assertSame(1, ItemDraft::count());
        $this->actingAs($owner)->postJson('/owner/uploads/'.$this->batch.'/prepare', ['title' => 'Retry'])->assertOk()->assertJsonPath('version', 3);
        $this->assertSame(0, ItemDraft::count());
        Storage::disk('public')->assertMissing(substr($image, 9));
    }
}
