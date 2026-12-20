<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Person;
use App\Models\Project;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PersonTest extends TestCase
{
    use RefreshDatabase;

    public function test_person_belongs_to_project(): void
    {
        $person = Person::factory()->create();

        $this->assertInstanceOf(Project::class, $person->project);
        $this->assertTrue($person->project->persons->contains($person));
    }

    public function test_same_distinct_id_cannot_be_saved_twice_in_one_project(): void
    {
        $project = Project::factory()->create();
        Person::factory()->for($project)->create(['distinct_id' => 'anon_123']);

        $this->expectException(UniqueConstraintViolationException::class);

        Person::factory()->for($project)->create(['distinct_id' => 'anon_123']);
    }

    public function test_same_distinct_id_can_exist_in_different_projects(): void
    {
        Person::factory()->create(['distinct_id' => 'anon_123']);
        Person::factory()->create(['distinct_id' => 'anon_123']);

        $this->assertDatabaseCount('persons', 2);
    }

    public function test_persons_are_deleted_with_their_project(): void
    {
        $person = Person::factory()->create();

        $person->project->delete();

        $this->assertModelMissing($person);
    }
}
