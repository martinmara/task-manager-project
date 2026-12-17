<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\Timesheet;
use Illuminate\Http\Request;

class TimesheetController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->loadMissing('roles');

        return inertia('Timesheets/Index', [
            'timesheets' => Timesheet::query()
                ->where('user_id', $user->id)
                ->orderByDesc('date')
                ->orderByDesc('start_time')
                ->get(),
            'tasks' => Task::visibleTo($user)->latest()->take(5)->get(),
            'teams' => Team::visibleTo($user)
                ->select(['teams.id', 'teams.name', 'teams.description'])
                ->with('members:id,name')
                ->withCount('members')
                ->get(),
            'projects' => Project::visibleTo($user)->get(),
            'user' => $user,
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        Timesheet::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('timesheets.index')->with('success', 'Timesheet submitted successfully.');
    }

    public function update(Request $request, int $id)
    {
        $timesheet = Timesheet::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $timesheet->update($validated);

        return redirect()->route('timesheets.index')->with('success', 'Timesheet updated successfully.');
    }
}
