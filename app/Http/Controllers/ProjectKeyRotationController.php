<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Projects\RotateProjectKeys;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class ProjectKeyRotationController extends Controller
{
    public function store(Project $project, RotateProjectKeys $rotateProjectKeys): RedirectResponse
    {
        Gate::authorize('update', $project);

        $result = $rotateProjectKeys->handle($project);

        return to_route('projects.index')
            ->with('plainSecretKey', $result->plainSecretKey)
            ->with('rotatedProjectName', $result->project->name);
    }
}
