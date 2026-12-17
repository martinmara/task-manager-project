<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->loadMissing('roles');

        return inertia('Projects/Index', [
            'projects' => Project::visibleTo($user)
                ->with('team:id,name')
                ->get(),
            'teams' => Team::visibleTo($user)
                ->select(['teams.id', 'teams.name', 'teams.description'])
                ->with('members:id,name')
                ->withCount('members')
                ->get(),
            'tasks' => Task::visibleTo($user)->latest()->take(5)->get(),
            'user' => $user,
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'team_id' => ['required', 'integer', 'exists:teams,id'],
        ]);

        Project::create($validated);

        return redirect()->route('projects.index')->with('success', 'Project created successfully.');
    }

    public function destroy(Request $request, Project $project)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project deleted successfully.');
    }
}
