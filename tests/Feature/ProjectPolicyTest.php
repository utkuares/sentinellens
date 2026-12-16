<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_organization_can_create_project(): void
    {
        $organization = Organization::factory()->create();

        $this->assertTrue($organization->owner->can('create', Project::class));
    }

    public function test_user_without_organization_cannot_create_project(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->can('create', Project::class));
    }

    public function test_user_without_organization_gets_403_on_store(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/projects', ['name' => 'Yetkisiz Proje'])
            ->assertForbidden();

        $this->assertDatabaseEmpty('projects');
    }

    public function test_owner_can_update_own_project(): void
    {
        $project = Project::factory()->create();

        $this->assertTrue($project->organization->owner->can('update', $project));
    }

    public function test_other_user_cannot_update_project(): void
    {
        $project = Project::factory()->create();
        $otherUser = Organization::factory()->create()->owner;

        $this->assertFalse($otherUser->can('update', $project));
    }
}
