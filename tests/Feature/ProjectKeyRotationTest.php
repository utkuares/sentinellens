<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectKeyRotationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_rotate_keys_and_old_secret_key_becomes_invalid(): void
    {
        $organization = Organization::factory()->create();
        $this->actingAs($organization->owner)->post('/projects', ['name' => 'Blogum']);
        $oldPlainSecretKey = session('plainSecretKey');
        $project = Project::query()->sole();
        $oldPublicKey = $project->public_key;

        $this->post("/projects/{$project->id}/key-rotations")
            ->assertRedirect('/projects');

        $newPlainSecretKey = session('plainSecretKey');
        $project->refresh();

        $this->assertIsString($newPlainSecretKey);
        $this->assertNotSame($oldPlainSecretKey, $newPlainSecretKey);
        $this->assertNotSame($oldPublicKey, $project->public_key);
        $this->assertSame(hash('sha256', $newPlainSecretKey), $project->secret_key_hash);
        $this->assertDatabaseMissing('projects', [
            'secret_key_hash' => hash('sha256', $oldPlainSecretKey),
        ]);
    }

    public function test_other_user_cannot_rotate_keys(): void
    {
        $project = Project::factory()->create();
        $otherUser = Organization::factory()->create()->owner;
        $oldSecretKeyHash = $project->secret_key_hash;

        $this->actingAs($otherUser)
            ->post("/projects/{$project->id}/key-rotations")
            ->assertForbidden();

        $this->assertSame($oldSecretKeyHash, $project->refresh()->secret_key_hash);
    }

    public function test_guest_cannot_rotate_keys(): void
    {
        $project = Project::factory()->create();

        $this->post("/projects/{$project->id}/key-rotations")
            ->assertRedirect('/login');
    }
    }