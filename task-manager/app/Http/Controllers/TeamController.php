<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->loadMissing('roles');
        $isAdmin = $user->isAdmin();

        return inertia('Teams/Index', [
            'teams' => Team::visibleTo($user)
                ->select(['teams.id', 'teams.name', 'teams.description'])
                ->with('members:id,name')
                ->withCount('members')
                ->get(),
            'users' => $isAdmin ? User::query()->select('id', 'name')->orderBy('name')->get() : [],
            'tasks' => Task::visibleTo($user)->latest()->take(5)->get(),
            'projects' => Project::visibleTo($user)->get(),
            'user' => $user,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);

        $team = Team::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $team->members()->sync($validated['member_ids'] ?? []);

        return redirect()->route('teams.index')->with('success', 'Team created successfully.');
    }

    public function update(Request $request, Team $team)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
        ]);

        $team->update($validated);

        return redirect()->back()->with('success', 'Team updated successfully.');
    }

    public function destroy(Request $request, Team $team)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $team->delete();

        return redirect()->route('teams.index')->with('success', 'Team deleted.');
    }
}
