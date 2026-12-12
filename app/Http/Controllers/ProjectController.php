<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\View\View;

final class ProjectController extends Controller
{
    public function index(#[CurrentUser] User $user): View
    {
        $projects = $user->personalOrganization->projects()
            ->latest()
            ->get(['id', 'name', 'public_key', 'created_at']);

        return view('projects.index', ['projects' => $projects]);
    }
}
