<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CreateProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_project_under_given_organization(): void
    {
        $organization = Organization::factory()->create();

        $result = app(CreateProject::class)->handle($organization, 'Blogum');

        $this->assertTrue($result->project->exists);
        $this->assertSame('Blogum', $result->project->name);
        $this->assertSame($organization->id, $result->project->organization_id);
        $this->assertStringStartsWith('pk_', $result->project->public_key);
    }

    public function test_it_returns_plain_secret_once_and_stores_only_its_hash(): void
    {
        $organization = Organization::factory()->create();

        $result = app(CreateProject::class)->handle($organization, 'Blogum');

        $this->assertStringStartsWith('sk_', $result->plainSecretKey);
        $this->assertDatabaseHas('projects', [
            'id' => $result->project->id,
            'secret_key_hash' => hash('sha256', $result->plainSecretKey),
        ]);
        $this->assertDatabaseMissing('projects', [
            'secret_key_hash' => $result->plainSecretKey,
        ]);
    }
}
