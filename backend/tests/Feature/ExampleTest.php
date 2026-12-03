<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_auth_pages_render_the_split_stage_design(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Every voice')
            ->assertSee('class="auth-submit"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('Every voice')
            ->assertSee('class="auth-submit"', false);
    }

    public function test_library_renders_published_songs_in_the_stage_layout(): void
    {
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

        $this->get('/')
            ->assertOk()
            ->assertSee('Big chorus.')
            ->assertSee('Midnight Chorus')
            ->assertSee('The House Band')
            ->assertSee('03:33');

        $this->get('/?view=popular')
            ->assertOk()
            ->assertSee('Midnight Chorus');

        $this->get('/?view=recently-added')
            ->assertOk()
            ->assertSee('Midnight Chorus');
    }
}
