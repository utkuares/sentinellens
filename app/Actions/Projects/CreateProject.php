<?php

declare(strict_types=1);

namespace App\Actions\Projects;

use App\Models\Organization;
use App\Services\ProjectKeyGenerator;

final readonly class CreateProject
{
    public function __construct(
        private ProjectKeyGenerator $keyGenerator,
    ) {}

    public function handle(Organization $organization, string $name): CreatedProject
    {
        $keys = $this->keyGenerator->generate();

        $project = $organization->projects()->make(['name' => $name]);
        $project->assignKeys($keys);
        $project->save();

        return new CreatedProject($project, $keys->plainSecretKey);
    }
}
