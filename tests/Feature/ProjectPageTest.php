<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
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

    public function test_user_without_organization_sees_empty_project_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/projects')
            ->assertOk()
            ->assertSee('Henüz projen yok.');
    }

    public function test_user_without_organization_cannot_create_project(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/projects', ['name' => 'Sahipsiz Proje'])
            ->assertForbidden();

        $this->assertDatabaseEmpty('projects');
    }

    public function test_user_can_create_project_and_sees_secret_key_once(): void
    {
        $organization = Organization::factory()->create();

        $response = $this->actingAs($organization->owner)
            ->post('/projects', ['name' => 'Yeni Blog']);

        $response->assertRedirect('/projects');

        $project = Project::query()->sole();
        $this->assertTrue($project->organization->is($organization));
        $this->assertSame('Yeni Blog', $project->name);

        $plainSecretKey = session('plainSecretKey');
        $this->assertIsString($plainSecretKey);
        $this->assertSame(hash('sha256', $plainSecretKey), $project->secret_key_hash);

        $this->get('/projects')
            ->assertOk()
            ->assertSee($plainSecretKey);

        $this->get('/projects')
            ->assertOk()
            ->assertDontSee($plainSecretKey);
    }

    public function test_project_name_is_required(): void
    {
        $organization = Organization::factory()->create();

        $this->actingAs($organization->owner)
            ->post('/projects', ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseEmpty('projects');
    }

    public function test_project_name_with_only_whitespace_is_rejected(): void
    {
        $organization = Organization::factory()->create();

        $this->actingAs($organization->owner)
            ->post('/projects', ['name' => '   '])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseEmpty('projects');
    }

    public function test_project_name_is_trimmed_before_saving(): void
    {
        $organization = Organization::factory()->create();

        $this->actingAs($organization->owner)
            ->post('/projects', ['name' => '  Blog  '])
            ->assertRedirect('/projects');

        $this->assertSame('Blog', Project::query()->sole()->name);
    }

    public function test_organization_id_from_form_is_ignored(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();

        $this->actingAs($organization->owner)
            ->post('/projects', [
                'name' => 'Sızma Denemesi',
                'organization_id' => $otherOrganization->id,
            ])
            ->assertRedirect('/projects');

        $this->assertTrue(Project::query()->sole()->organization->is($organization));
        $this->assertSame(0, $otherOrganization->projects()->count());
    }

    public function test_guest_cannot_create_project(): void
    {
        $this->post('/projects', ['name' => 'Misafir Projesi'])
            ->assertRedirect('/login');

        $this->assertDatabaseEmpty('projects');
    }
}
