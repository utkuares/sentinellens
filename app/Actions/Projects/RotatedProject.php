<?php

declare(strict_types=1);

namespace App\Actions\Projects;

use App\Models\Project;

final readonly class RotatedProject
{
    public function __construct(
        public Project $project,
        public string $plainSecretKey,
    ) {}
}
