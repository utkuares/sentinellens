<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

final class ProjectPolicy
{
    public function create(User $user): bool
    {
        return $user->personalOrganization()->exists();
    }

    public function update(User $user, Project $project): bool
    {
        return $project->organization()
            ->where('owner_id', $user->id)
            ->exists();
    }
}
