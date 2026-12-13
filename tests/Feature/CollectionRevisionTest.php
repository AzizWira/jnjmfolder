<?php

namespace Tests\Feature;

use App\Models\CatalogOption;
use App\Models\CollectionState;
use App\Models\Era;
use App\Models\Item;
use App\Models\ItemDraft;
use App\Models\SiteSetting;
use App\Models\UploadBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CollectionRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::create(['id' => 1]);
    }

    private function item(array $attributes = []): Item
    {
        return Item::create($attributes + ['era_id' => Era::firstOrCreate(['name' => 'BOTH SIDES'])->id, 'title' => 'Keepsake', 'member' => 'Jeno', 'category' => 'Photocard', 'benefit' => 'Album', 'image' => '/assets/catalog/test.webp']);
    }

    public function test_options_are_dynamic_and_only_owners_can_manage_them(): void
    {
        $this->get('/owner/options')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->post('/owner/options', ['kind' => 'member', 'label' => 'New artist', 'position' => 4])->assertForbidden();
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $this->post('/owner/options', ['kind' => 'member', 'label' => 'New artist', 'position' => 4])->assertSessionHasNoErrors();
        $this->get('/gallery?member=New%20artist')->assertOk()->assertSee('New artist');
        $this->get('/owner/items/create')->assertOk()->assertSee('New artist');
        $this->post('/owner/options', ['kind' => 'benefit', 'label' => 'Tour exclusive', 'position' => 9, 'family' => 'Merchandise'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('catalog_options', ['kind' => 'benefit', 'label' => 'Tour exclusive', 'family' => 'Merchandise']);
    }

    public function test_renaming_options_updates_active_archived_and_draft_items_without_losing_collection_marks(): void
    {
        $owner = User::factory()->create(['email' => config('jnjm.owner_email')]);
        $active = $this->item();
        $archived = $this->item(['title' => 'Archived card']);
        $archived->delete();
        CollectionState::create(['user_id' => $owner->id, 'item_id' => $active->id, 'status' => 'have', 'favorite' => true]);
        $batch = UploadBatch::create(['id' => (string) Str::uuid(), 'user_id' => $owner->id, 'title' => 'Legacy draft']);
        $batch->rows()->create(['id' => (string) Str::uuid(), 'member' => 'Jeno']);
        $option = CatalogOption::where('kind', 'member')->where('label', 'Jeno')->firstOrFail();
        $this->actingAs($owner)->put('/owner/options/'.$option->id, ['kind' => 'member', 'label' => 'JENO', 'position' => 0])->assertSessionHasNoErrors();
        $this->assertSame('JENO', $active->fresh()->member);
        $this->assertSame('JENO', $archived->fresh()->member);
        $this->assertSame('JENO', ItemDraft::first()->member);
        $this->assertDatabaseHas('collection_states', ['item_id' => $active->id, 'status' => 'have', 'favorite' => true]);
    }

    public function test_deleting_used_options_requires_a_replacement_and_preserves_items(): void
    {
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $item = $this->item();
        $option = CatalogOption::where('kind', 'category')->where('label', 'Photocard')->firstOrFail();
        $replacement = CatalogOption::where('kind', 'category')->where('label', 'Photo Item')->firstOrFail();
        $wrongKind = CatalogOption::where('kind', 'member')->first();
        $this->delete('/owner/options/'.$option->id)->assertSessionHasErrors('replacement');
        $this->delete('/owner/options/'.$option->id, ['replacement' => $wrongKind->id])->assertSessionHasErrors('replacement');
        $this->delete('/owner/options/'.$option->id, ['replacement' => $replacement->id])->assertSessionHasNoErrors();
        $this->assertSame('Photo Item', $item->fresh()->category);
        $this->assertSame(1, Item::count());
        $this->assertNull($option->fresh());
    }

    public function test_gallery_hierarchy_and_detail_navigation_use_member_category_and_benefit_order(): void
    {
        $jaemin = $this->item(['member' => 'Jaemin', 'title' => 'Jaemin album']);
        $merch = $this->item(['category' => 'Other Merchandise', 'benefit' => 'Merchandise', 'title' => 'Jeno doll']);
        $pob = $this->item(['benefit' => 'Pre-order Benefit (POB)', 'title' => 'Jeno POB']);
        $album = $this->item(['title' => 'Jeno album']);
        $response = $this->get('/gallery')->assertOk();
        $this->assertSame([$album->id, $pob->id, $merch->id, $jaemin->id], $response->viewData('navigationIds')->all());
        $response->assertSeeInOrder(['BOTH SIDES', 'Jeno album', 'Jeno POB', 'Jeno doll', 'Jaemin album']);
    }

    public function test_home_keeps_the_latest_sixteen_items_without_pagination_and_more_has_separate_sections(): void
    {
        foreach (range(1, 20) as $number) {
            $this->item(['title' => 'Card '.$number]);
        }
        $home = $this->get('/?page=2')->assertOk()->assertSee('Card 20')->assertDontSee('Card 1<', false);
        $this->assertCount(16, $home->viewData('items'));
        $home->assertDontSee('class="pagination"', false);
        $more = $this->get('/more')->assertOk();
        foreach (['04 / ABOUT', '05 / COLLECTION INFORMATION', '06 / CREDITS', '07 / COPYRIGHT', '08 / CONTACT'] as $section) {
            $more->assertSee($section);
        }
        $more->assertSee('All things JNJM merchandise')->assertSee('Every little piece, in one folder');
    }
}
