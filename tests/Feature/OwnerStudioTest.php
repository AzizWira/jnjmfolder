<?php

namespace Tests\Feature;

use App\Models\Era;
use App\Models\Item;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        SiteSetting::create(['id' => 1]);
    }

    public function test_every_studio_page_is_protected_from_guests_and_regular_users(): void
    {
        foreach (['/owner', '/owner/items', '/owner/music', '/owner/members', '/owner/eras'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->actingAs(User::factory()->create());
        foreach (['/owner', '/owner/items', '/owner/music', '/owner/members', '/owner/eras'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_dashboard_charts_count_actual_registrations_in_each_calendar_month(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 4));
        $owner = User::factory()->create(['email' => config('jnjm.owner_email')]);
        User::factory()->create(['created_at' => now()->startOfMonth()->subSecond()]);
        User::factory()->create(['created_at' => now()->startOfMonth()->subMonths(6)]);
        $response = $this->actingAs($owner)->get('/owner')->assertOk();
        $months = $response->viewData('months');
        $this->assertCount(6, $months);
        $this->assertSame(1, $months[5]['value']);
        $this->assertSame(1, $months[4]['value']);
        $this->assertSame(2, $months->sum('value'));
        $this->assertSame(3, $response->viewData('stats')['Registered members']);
        $response->assertSee('signup-bars')->assertSee('storage-ring');
        $this->get('/owner/music')->assertOk()->assertSee('Save music settings');
        $this->get('/owner/eras')->assertOk()->assertSee('Add era');
    }

    public function test_items_are_separated_by_archive_status_and_member_search_does_not_expose_other_results(): void
    {
        $owner = User::factory()->create(['email' => config('jnjm.owner_email')]);
        $era = Era::create(['name' => 'BOTH SIDES']);
        $active = Item::create(['era_id' => $era->id, 'title' => 'Active keepsake', 'member' => 'Jeno', 'category' => 'Photocard', 'benefit' => 'Album', 'image' => '/storage/items/a.webp']);
        $archived = $active->replicate()->fill(['title' => 'Archived keepsake']);
        $archived->save();
        $archived->delete();
        $this->actingAs($owner)->get('/owner/items')->assertOk()->assertSee('Active keepsake')->assertDontSee('Archived keepsake')->assertSee('data-confirm-archive', false);
        $this->get('/owner/items?status=archived')->assertOk()->assertSee('Archived keepsake')->assertDontSee('Active keepsake')->assertSee('data-confirm-delete', false);
        $this->get('/owner/items?q=missing')->assertOk()->assertDontSee('Active keepsake');
        User::factory()->create(['name' => 'Matching collector', 'email' => 'match@example.com']);
        $this->get('/owner/members?q=Matching')->assertOk()->assertSee('match@example.com')->assertDontSee($owner->email);
    }
}
