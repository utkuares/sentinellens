<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Project;
use App\Services\ProjectKeyGenerator;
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

    public function test_assign_keys_stores_public_key_and_only_secret_hash(): void
    {
        $project = Project::factory()->create();
        $keys = (new ProjectKeyGenerator)->generate();

        $project->assignKeys($keys);
        $project->save();

        $storedProject = $project->fresh();
        $this->assertSame($keys->publicKey, $storedProject->public_key);
        $this->assertSame($keys->secretKeyHash, $storedProject->secret_key_hash);
        $this->assertDatabaseMissing('projects', ['secret_key_hash' => $keys->plainSecretKey]);
    }
}
