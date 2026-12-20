<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Person;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_belongs_to_project(): void
    {
        $event = Event::factory()->create();

        $this->assertInstanceOf(Project::class, $event->project);
        $this->assertTrue($event->project->events->contains($event));
    }

    public function test_event_can_belong_to_person(): void
    {
        $person = Person::factory()->create();
        $event = Event::factory()->for($person->project)->for($person)->create();

        $this->assertTrue($event->person->is($person));
        $this->assertTrue($person->events->contains($event));
    }

    public function test_event_without_person_is_allowed(): void
    {
        $event = Event::factory()->create();

        $this->assertNull($event->person);
    }

    public function test_properties_and_dates_are_cast(): void
    {
        $event = Event::factory()->custom('signup', ['plan' => 'pro'])->create();

        $event->refresh();

        $this->assertSame(['plan' => 'pro'], $event->properties);
        $this->assertInstanceOf(Carbon::class, $event->occurred_at);
    }

    public function test_events_are_deleted_with_their_project(): void
    {
        $event = Event::factory()->create();

        $event->project->delete();

        $this->assertModelMissing($event);
    }

    public function test_deleting_person_keeps_event_and_clears_person_id(): void
    {
        $person = Person::factory()->create();
        $event = Event::factory()->for($person->project)->for($person)->create();

        $person->delete();

        $this->assertNull($event->fresh()->person_id);
    }
}
