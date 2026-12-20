<?php

declare(strict_types=1);

namespace App\Actions\Projects;

use App\Models\Project;
use App\Services\ProjectKeyGenerator;

final readonly class RotateProjectKeys
{
    public function __construct(
        private ProjectKeyGenerator $keyGenerator,
    ) {}

    public function handle(Project $project): RotatedProject
    {
        $keys = $this->keyGenerator->generate();

        $project->assignKeys($keys);
        $project->save();

        return new RotatedProject($project, $keys->plainSecretKey);
    }
}
