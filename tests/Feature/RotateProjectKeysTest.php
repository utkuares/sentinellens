<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Projects\RotatedProject;
use App\Actions\Projects\RotateProjectKeys;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RotateProjectKeysTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_rotated_project_for_given_project(): void
    {
        $project = Project::factory()->create();

        $result = app(RotateProjectKeys::class)->handle($project);

        $this->assertInstanceOf(RotatedProject::class, $result);
        $this->assertTrue($result->project->is($project));
    }

    public function test_it_returns_new_plain_secret_and_stores_only_its_hash(): void
    {
        $project = Project::factory()->create();
        $oldSecretKeyHash = $project->secret_key_hash;

        $result = app(RotateProjectKeys::class)->handle($project);

        $this->assertStringStartsWith('sk_', $result->plainSecretKey);
        $this->assertNotSame($oldSecretKeyHash, $project->fresh()->secret_key_hash);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'secret_key_hash' => hash('sha256', $result->plainSecretKey),
        ]);
        $this->assertDatabaseMissing('projects', [
            'secret_key_hash' => $result->plainSecretKey,
        ]);
    }
}
