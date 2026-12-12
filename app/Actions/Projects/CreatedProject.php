<?php

declare(strict_types=1);

namespace App\Actions\Projects;

use App\Models\Project;

final readonly class CreatedProject
{
    public function __construct(
        public Project $project,
        public string $plainSecretKey,
    ) {}
}
