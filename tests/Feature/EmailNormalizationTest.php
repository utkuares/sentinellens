<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class EmailNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_email_in_lowercase_and_user_can_log_in(): void
    {
        $this->post('/register', [
            'name' => 'Büyük Harfli',
            'email' => 'Test@Example.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'TEST@example.com',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_same_email_with_different_case_cannot_register_twice(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->post('/register', [
            'name' => 'Kopya',
            'email' => 'USER@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::query()->count());
    }

    public function test_profile_update_stores_email_in_lowercase(): void
    {
        $user = User::factory()->create();

        app(UpdateUserProfileInformation::class)->update($user, [
            'name' => $user->name,
            'email' => 'New@Example.COM',
        ]);

        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_profile_update_rejects_taken_email_with_different_case(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        app(UpdateUserProfileInformation::class)->update($user, [
            'name' => $user->name,
            'email' => 'TAKEN@example.com',
        ]);
    }
}
