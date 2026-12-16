<?php

namespace Database\Factories;

use App\Models\Person;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstSeenAt = fake()->dateTimeBetween('-30 days', '-1 day');

        return [
            'project_id' => Project::factory(),
            'distinct_id' => 'anon_'.fake()->uuid(),
            'first_seen_at' => $firstSeenAt,
            'last_seen_at' => fake()->dateTimeBetween($firstSeenAt, 'now'),
        ];
    }
}
