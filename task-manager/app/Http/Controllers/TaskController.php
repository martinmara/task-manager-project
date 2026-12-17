<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->loadMissing('roles');

        $teams = Team::visibleTo($user)
            ->select(['teams.id', 'teams.name', 'teams.description'])
            ->with('members:id,name')
            ->withCount('members')
            ->get();

        $projectsQuery = Project::visibleTo($user);
        if ($user->isAdmin()) {
            $projectsQuery->with(['team:id,name,user_id', 'team.members:id,name', 'team.owner:id,name']);
        } else {
            $projectsQuery->with('team:id,name');
        }
        $projects = $projectsQuery->get();

        $tasks = Task::visibleTo($user)
            ->with(['project:id,name,team_id', 'project.team:id,name', 'user:id,name'])
            ->latest()
            ->get();

        return inertia('Tasks/Index', [
            'tasks' => $tasks,
            'projects' => $projects,
            'teams' => $teams,
            'user' => $user,
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'comments' => ['nullable', 'string', 'max:5000'],
        ]);

        $project = Project::with('team')->findOrFail($validated['project_id']);
        $team = $project->team;
        $assigneeIsTeamMember = (int) $team->user_id === (int) $validated['user_id']
            || $team->members()->whereKey($validated['user_id'])->exists();

        if (!$assigneeIsTeamMember) {
            throw ValidationException::withMessages([
                'user_id' => 'Choose a user who belongs to the selected project team.',
            ]);
        }

        Task::create([
            ...$validated,
            'status' => 'todo',
        ]);

        return redirect()->route('tasks.index')->with('success', 'Task created successfully.');
    }

    public function destroy(Request $request, Task $task)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully.');
    }

    public function complete(Request $request, Task $task)
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->isAdmin() || (int) $task->user_id === (int) $user->id),
            403
        );

        $task->update(['status' => 'done']);

        return redirect()->route('tasks.index')->with('success', 'Task marked as completed.');
    }

    public function updateComment(Request $request, Task $task)
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->isAdmin() || (int) $task->user_id === (int) $user->id),
            403
        );

        $validated = $request->validate([
            'comments' => ['nullable', 'string', 'max:5000'],
        ]);

        $task->update($validated);

        return redirect()->back()->with('success', 'Comment updated.');
    }
}
