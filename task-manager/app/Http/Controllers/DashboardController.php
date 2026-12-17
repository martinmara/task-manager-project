<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->loadMissing('roles');

        $teams = Team::visibleTo($user)
            ->select(['teams.id', 'teams.name', 'teams.description'])
            ->with('members:id,name')
            ->withCount('members')
            ->get();

        $projects = Project::visibleTo($user)
            ->with('team:id,name')
            ->withCount(['tasks' => function ($query) use ($user) {
                if (!$user->isAdmin()) {
                    $query->where('user_id', $user->id);
                }
            }])
            ->get();

        $tasks = Task::visibleTo($user)
            ->with('project:id,name,team_id')
            ->latest()
            ->take(5)
            ->get();

        return Inertia::render('Dashboard', [
            'projects' => $projects,
            'tasks' => $tasks,
            'teams' => $teams,
            'user' => $user,
            'isAdmin' => $user->isAdmin(),
        ]);
    }
}
