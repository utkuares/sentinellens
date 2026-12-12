<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/projects')->assertRedirect('/login');
    }

    public function test_user_sees_only_own_projects(): void
    {
        $organization = Organization::factory()->create();
        Project::factory()->for($organization)->create(['name' => 'Benim Blogum']);
        Project::factory()->create(['name' => 'Başkasının Sitesi']);

        $this->actingAs($organization->owner)
            ->get('/projects')
            ->assertOk()
            ->assertSee('Benim Blogum')
            ->assertDontSee('Başkasının Sitesi');
    }
}
