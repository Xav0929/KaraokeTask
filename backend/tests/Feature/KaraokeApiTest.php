<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaraokeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_shared_user_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Maya Singer',
            'email' => 'MAYA@example.test',
            'password' => 'A-strong-password1',
            'password_confirmation' => 'A-strong-password1',
            'device_name' => 'Test phone',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'maya@example.test')
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'role'], 'token']);

        $user = User::where('email', 'maya@example.test')->firstOrFail();
        $this->assertSame('singer', $user->role);

        $this->withToken($response->json('token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_web_registered_account_can_sign_in_to_the_mobile_api(): void
    {
        $this->post('/register', [
            'name' => 'Shared Account',
            'email' => 'shared@example.test',
            'password' => 'A-strong-password1',
            'password_confirmation' => 'A-strong-password1',
        ])->assertRedirect();

        $this->postJson('/api/auth/login', [
            'email' => 'shared@example.test',
            'password' => 'A-strong-password1',
        ])->assertOk()->assertJsonPath('user.email', 'shared@example.test');
    }

    public function test_only_published_rights_verified_songs_appear_in_catalog_search(): void
    {
        $category = Category::create(['name' => 'Jazz', 'slug' => 'jazz']);
        $published = Song::create([
            'category_id' => $category->id,
            'title' => 'Moonlight Session',
            'artist' => 'House Band',
            'language' => 'English',
            'media_provider' => 'youtube',
            'media_reference' => 'abcdefghijk',
            'license_name' => 'Public-domain arrangement',
            'rights_verified_at' => now(),
            'is_published' => true,
        ]);
        Song::create([
            'title' => 'Unverified draft',
            'artist' => 'Unknown',
            'is_published' => true,
        ]);

        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->getJson('/api/songs?search=MOONLIGHT')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.0.playback.embed_url', 'https://www.youtube-nocookie.com/embed/abcdefghijk');

        $this->getJson('/api/songs/'.$published->id.'/playback')
            ->assertOk()
            ->assertJsonPath('embed_url', 'https://www.youtube-nocookie.com/embed/abcdefghijk');
    }

    public function test_authenticated_user_data_is_saved_through_the_shared_api(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        $song = Song::create([
            'category_id' => $category->id,
            'title' => 'Original Song',
            'artist' => 'Local Artist',
            'language' => 'English',
            'license_name' => 'Original work',
            'rights_verified_at' => now(),
            'is_published' => true,
        ]);
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/favorites/'.$song->id)->assertCreated();
        $playlistId = $this->postJson('/api/playlists', ['name' => 'Friday set'])
            ->assertCreated()
            ->json('data.id');
        $this->postJson("/api/playlists/{$playlistId}/songs", ['song_id' => $song->id])->assertCreated();
        $this->postJson('/api/queue', ['song_id' => $song->id])->assertCreated();

        $this->getJson('/api/favorites')->assertOk()->assertJsonPath('data.0.id', $song->id);
        $this->getJson("/api/playlists/{$playlistId}")->assertOk()->assertJsonPath('data.0.id', $song->id);
        $this->getJson('/api/queue')->assertOk()->assertJsonPath('data.0.song.id', $song->id);
    }

    public function test_admin_song_cannot_be_published_without_verified_rights(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Classics', 'slug' => 'classics']);
        $this->actingAs($admin, 'sanctum');

        $this->postJson('/api/admin/songs', [
            'title' => 'Unlicensed track',
            'artist' => 'Unknown',
            'category_id' => $category->id,
            'language' => 'English',
            'is_published' => true,
            'rights_verified' => false,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['rights_verified']);

        $this->assertDatabaseMissing('songs', ['title' => 'Unlicensed track']);
    }
}
