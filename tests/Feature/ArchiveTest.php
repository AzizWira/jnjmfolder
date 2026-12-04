<?php

namespace Tests\Feature;

use App\Models\CollectionState;
use App\Models\Era;
use App\Models\Item;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::create(['id' => 1]);
    }

    private function item(): Item
    {
        $era = Era::firstOrCreate(['name' => 'BOTH SIDES']);

        return Item::create([
            'era_id' => $era->id, 'title' => 'Jeno album card', 'member' => 'Jeno',
            'category' => 'Photocard', 'benefit' => 'Album', 'image' => '/assets/catalog/JENO%20Best%20Side.webp',
        ]);
    }

    public function test_public_archive_and_details_are_available_but_tracking_requires_login(): void
    {
        $item = $this->item();
        $this->get('/')->assertOk()->assertSee('Jeno album card');
        $this->get('/gallery?member=Jeno')->assertOk()->assertSee('1 items');
        $this->get('/items/'.$item->id)->assertOk()->assertJsonPath('signedIn', false);
        $this->patchJson('/items/'.$item->id.'/state', ['status' => 'have'])->assertUnauthorized();
        $this->get('/my-folder')->assertRedirect('/login');
        $this->get('/owner')->assertRedirect('/login');
    }

    public function test_favorite_can_stand_alone_and_combine_with_status_without_affecting_another_user(): void
    {
        $item = $this->item();
        $first = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($first)->patchJson('/items/'.$item->id.'/state', ['favorite' => true])->assertOk()->assertJsonPath('favorite', true);
        $this->get('/my-folder')->assertSee('Jeno album card');
        $this->patchJson('/items/'.$item->id.'/state', ['status' => 'have'])->assertOk()->assertJson(['status' => 'have', 'favorite' => true]);
        $this->actingAs($other)->get('/items/'.$item->id)->assertJsonPath('state', null);
        $this->get('/my-folder')->assertDontSee('Jeno album card');
        $this->patchJson('/items/'.$item->id.'/state', ['status' => 'want'])->assertOk();
        $this->assertDatabaseHas('collection_states', ['user_id' => $first->id, 'status' => 'have', 'favorite' => true]);
        $this->assertDatabaseHas('collection_states', ['user_id' => $other->id, 'status' => 'want']);
    }

    public function test_reset_clears_status_and_favorites_for_only_the_current_user(): void
    {
        $item = $this->item();
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach ([$user, $other] as $account) {
            CollectionState::create(['item_id' => $item->id, 'user_id' => $account->id, 'status' => 'want', 'favorite' => true]);
        }
        $this->actingAs($user)->post('/my-folder/reset')->assertRedirect('/my-folder');
        $this->assertDatabaseMissing('collection_states', ['user_id' => $user->id]);
        $this->assertDatabaseHas('collection_states', ['user_id' => $other->id, 'favorite' => true]);
    }

    public function test_untracked_with_no_favorite_disappears_from_folder_and_invalid_status_is_rejected(): void
    {
        $item = $this->item();
        $this->actingAs(User::factory()->create());
        $this->patchJson('/items/'.$item->id.'/state', ['status' => 'dont_have'])->assertUnprocessable();
        $this->patchJson('/items/'.$item->id.'/state', ['status' => 'otw'])->assertOk();
        $this->patchJson('/items/'.$item->id.'/state', ['status' => null, 'favorite' => false])->assertOk();
        $this->assertDatabaseCount('collection_states', 0);
    }

    public function test_owner_pages_require_verified_owner_email_and_archiving_preserves_collection_marks(): void
    {
        $item = $this->item();
        $regular = User::factory()->create();
        $this->actingAs($regular)->get('/owner')->assertForbidden();
        $owner = User::factory()->create(['email' => config('jnjm.owner_email'), 'email_verified_at' => null]);
        $this->actingAs($owner)->get('/owner')->assertForbidden();
        $owner->forceFill(['email_verified_at' => now()])->save();
        $this->get('/owner')->assertOk()->assertSee('Owner studio');
        CollectionState::create(['item_id' => $item->id, 'user_id' => $regular->id, 'status' => 'have']);
        $this->delete('/owner/items/'.$item->id)->assertRedirect();
        $this->get('/items/'.$item->id)->assertNotFound();
        $this->assertDatabaseCount('collection_states', 1);
        $this->post('/owner/items/'.$item->id.'/restore')->assertRedirect();
        $this->get('/items/'.$item->id)->assertOk();
    }

    public function test_both_owner_accounts_can_access_the_dashboard_after_verification(): void
    {
        foreach (['wira123widodo@gmail.com', 'samocatjj2313@gmail.com'] as $email) {
            $owner = User::factory()->create(['email' => $email, 'email_verified_at' => null]);
            $this->actingAs($owner)->get('/owner')->assertForbidden();
            $owner->forceFill(['email_verified_at' => now()])->save();
            $this->get('/owner')->assertOk()->assertSee('Owner studio');
        }
    }

    public function test_email_link_get_does_not_login_and_post_consumes_token_only_once(): void
    {
        $token = str_repeat('a', 64);
        DB::table('login_links')->insert(['email' => 'collector@example.com', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(15)]);
        $this->get('/auth/email/'.$token)->assertOk();
        $this->assertGuest();
        $this->post('/auth/email/'.$token)->assertRedirect('/my-folder');
        $this->assertAuthenticated();
        $this->assertNotNull(auth()->user()->email_verified_at);
        $this->post('/auth/email/'.$token)->assertGone();
        $expired = str_repeat('b', 64);
        DB::table('login_links')->insert(['email' => 'collector@example.com', 'token_hash' => hash('sha256', $expired), 'expires_at' => now()->subMinute()]);
        $this->post('/auth/email/'.$expired)->assertGone();
    }

    public function test_email_delivery_is_themed_and_login_request_is_rate_limited(): void
    {
        Mail::fake();
        $this->post('/auth/email', ['email' => 'Collector@Example.com'])->assertSessionHas('success');
        $this->assertDatabaseHas('login_links', ['email' => 'collector@example.com']);
        $html = view('emails.login', ['url' => 'https://example.com/auth/email/test'])->render();
        $this->assertStringContainsString('Your little folder', $html);
        $this->assertStringContainsString('Open my folder', $html);
        $this->post('/auth/email', ['email' => 'collector@example.com']);
        $this->post('/auth/email', ['email' => 'collector@example.com']);
        $this->post('/auth/email', ['email' => 'collector@example.com'])->assertStatus(429);
    }

    public function test_verified_google_identity_is_linked_to_the_owner_account(): void
    {
        $google = (new GoogleUser)->map(['id' => 'google-test-id', 'name' => 'Owner', 'email' => config('jnjm.owner_email')]);
        $google->setRaw(['email_verified' => true]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
        $this->get('/auth/google/callback')->assertRedirect('/my-folder');
        $this->assertTrue(auth()->user()->isOwner());
    }

    public function test_owner_can_publish_and_edit_an_uploaded_item(): void
    {
        Storage::fake('public');
        $era = Era::create(['name' => 'A new era']);
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $data = ['title' => 'A new card', 'era_id' => $era->id, 'member' => 'Jaemin', 'category' => 'Photocard', 'benefit' => 'Album'];
        $this->post('/owner/items', $data + ['photo' => UploadedFile::fake()->image('card.png')])->assertRedirect('/owner/items');
        $item = Item::firstOrFail();
        Storage::disk('public')->assertExists(substr($item->image, 9));
        $data['title'] = 'An edited card';
        $this->put('/owner/items/'.$item->id, $data)->assertRedirect('/owner/items');
        $this->assertSame('An edited card', $item->fresh()->title);
        $this->post('/owner/eras', ['name' => 'Another era'])->assertRedirect();
        $this->assertDatabaseHas('eras', ['name' => 'Another era']);
    }

    public function test_reseeding_does_not_duplicate_or_restore_archived_items(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $count = Item::count();
        $this->assertSame(44, $count);
        $item = Item::firstOrFail();
        $item->delete();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($count, Item::withTrashed()->count());
        $this->assertTrue($item->fresh()->trashed());
    }

    public function test_music_replacement_toggle_and_removal_update_file_and_settings(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['email' => config('jnjm.owner_email')]));
        $audio = UploadedFile::fake()->create('soundtrack.mp3', 40, 'audio/mpeg');
        $this->post('/owner/music', ['music' => $audio, 'music_title' => 'A little tune', 'music_enabled' => '1'])->assertRedirect();
        $setting = SiteSetting::find(1);
        $this->assertTrue($setting->music_enabled);
        Storage::disk('public')->assertExists($setting->music_path);
        $oldPath = $setting->music_path;
        $this->post('/owner/music', ['remove' => '1'])->assertRedirect();
        $this->assertNull($setting->fresh()->music_path);
        $this->assertFalse($setting->fresh()->music_enabled);
        Storage::disk('public')->assertMissing($oldPath);
    }
}
