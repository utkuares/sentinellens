<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->domainWord(),
            'public_key' => 'pk_'.Str::random(32),
            'secret_key_hash' => hash('sha256', 'sk_'.Str::random(40)),
            'allowed_domains' => [fake()->domainName()],
            'retention_days' => 90,
            'timezone' => 'Europe/Istanbul',
        ];
    }
}
