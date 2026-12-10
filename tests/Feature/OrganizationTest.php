<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_personal_organization(): void
    {
        $this->post('/register', [
            'name' => 'Test Kullanıcı',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertCount(1, $user->ownedOrganizations);
        $this->assertDatabaseHas('organizations', [
            'owner_id' => $user->id,
            'name' => 'Kişisel Organizasyon',
        ]);
    }

    public function test_organization_belongs_to_its_owner(): void
    {
        $organization = Organization::factory()->create();

        $this->assertInstanceOf(User::class, $organization->owner);
        $this->assertTrue($organization->owner->ownedOrganizations->contains($organization));
    }
}
