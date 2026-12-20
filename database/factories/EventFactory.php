<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $occurredAt = fake()->dateTimeBetween('-30 days', 'now');

        return [
            'project_id' => Project::factory(),
            'person_id' => null,
            'session_id' => fake()->uuid(),
            'name' => 'pageview',
            'path' => '/'.fake()->slug(2),
            'referrer_host' => fake()->optional()->domainName(),
            'properties' => null,
            'ip_hash' => hash_hmac('sha256', fake()->ipv4(), 'test-key'),
            'browser' => fake()->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge']),
            'os' => fake()->randomElement(['Windows', 'macOS', 'Linux', 'Android', 'iOS']),
            'device_type' => fake()->randomElement(['desktop', 'mobile', 'tablet']),
            'country_code' => fake()->countryCode(),
            'city' => fake()->city(),
            'occurred_at' => $occurredAt,
            'received_at' => $occurredAt,
        ];
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function custom(string $name, array $properties = []): static
    {
        return $this->state(fn (): array => [
            'name' => $name,
            'properties' => $properties,
        ]);
    }
}
