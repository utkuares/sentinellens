<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_belongs_to_organization(): void
    {
        $project = Project::factory()->create();

        $this->assertInstanceOf(Organization::class, $project->organization);
        $this->assertTrue($project->organization->projects->contains($project));
    }

    public function test_keys_and_organization_cannot_be_mass_assigned(): void
    {
        $project = new Project([
            'name' => 'Blogum',
            'organization_id' => 999,
            'public_key' => 'pk_saldirgan',
        ]);

        $this->assertSame('Blogum', $project->name);
        $this->assertNull($project->organization_id);
        $this->assertNull($project->public_key);
    }

    public function test_secret_key_hash_is_hidden_when_serialized(): void
    {
        $project = Project::factory()->create();

        $this->assertArrayNotHasKey('secret_key_hash', $project->toArray());
    }

    public function test_allowed_domains_is_cast_to_array(): void
    {
        $project = Project::factory()->create(['allowed_domains' => ['blogum.com']]);

        $this->assertSame(['blogum.com'], $project->fresh()->allowed_domains);
    }
}
