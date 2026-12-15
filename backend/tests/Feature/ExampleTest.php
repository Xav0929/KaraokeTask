<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk();
    }

    public function test_auth_pages_render_the_split_stage_design(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('class="auth-stage"', false)
            ->assertSee('Karaoke library & synced lyrics')
            ->assertSee('class="auth-submit"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('class="auth-stage"', false)
            ->assertSee('Karaoke library & synced lyrics')
            ->assertSee('class="auth-submit"', false);
    }

    public function test_library_renders_published_songs_in_the_stage_layout(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Pop', 'slug' => 'pop']);
        Song::create([
            'category_id' => $category->id,
            'title' => 'Midnight Chorus',
            'artist' => 'The House Band',
            'language' => 'English',
            'duration_seconds' => 213,
            'license_name' => 'Original work',
            'rights_verified_at' => now(),
            'is_published' => true,
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Song library')
            ->assertSee('Jump back in')
            ->assertSee('Midnight Chorus')
            ->assertSee('The House Band')
            ->assertSee('03:33');

        $this->actingAs($user)
            ->get('/?view=popular')
            ->assertOk()
            ->assertSee('Midnight Chorus');

        $this->actingAs($user)
            ->get('/?view=recently-added')
            ->assertOk()
            ->assertSee('Midnight Chorus');
    }
}
