<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Projects\CreateProject;
use App\Http\Requests\StoreProjectRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ProjectController extends Controller
{
    public function index(#[CurrentUser] User $user): View
    {
        $projects = $user->personalOrganization?->projects()
            ->latest()
            ->get(['id', 'name', 'public_key', 'created_at'])
            ?? collect();

        return view('projects.index', ['projects' => $projects]);
    }

    public function store(StoreProjectRequest $request, CreateProject $createProject, #[CurrentUser] User $user): RedirectResponse
    {
        $result = $createProject->handle($user->personalOrganization, $request->string('name')->toString());

        return to_route('projects.index')
            ->with('plainSecretKey', $result->plainSecretKey)
            ->with('createdProjectName', $result->project->name);
    }
}
