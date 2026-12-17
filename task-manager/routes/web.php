<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use Inertia\Inertia;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TimesheetController;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
    ]);
});

/*
|--------------------------------------------------------------------------
| Authenticated users (ALL roles)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    // Teams (view only)
    Route::get('/teams', [TeamController::class, 'index'])
        ->name('teams.index');
    // Projects (view only)
    Route::get('/projects', [ProjectController::class, 'index'])
        ->name('projects.index');
    // Tasks (view only)
    Route::get('/tasks', [TaskController::class, 'index'])
        ->name('tasks.index');
    // Timesheets (all authenticated users)
    Route::get('/timesheets', [TimesheetController::class, 'index'])
        ->name('timesheets.index');
    Route::post('/timesheets', [TimesheetController::class, 'store'])
        ->name('timesheets.store');
    Route::put('/timesheets/{id}', [TimesheetController::class, 'update'])
        ->name('timesheets.update');

    // Task comments
    Route::put('/tasks/{task}/comment', [TaskController::class, 'updateComment'])
        ->name('tasks.comment');

    // Assigned users can complete their own tasks; the controller verifies ownership.
    Route::put('/tasks/{task}/complete', [TaskController::class, 'complete'])
        ->name('tasks.complete');
});

/*
|--------------------------------------------------------------------------
| ADMIN-ONLY routes
|--------------------------------------------------------------------------
| Requires role "Admin"
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'admin'])->group(function () {

    // Teams (create / update / delete)
    Route::post('/teams', [TeamController::class, 'store'])
        ->name('teams.store');
    Route::put('/teams/{team}', [TeamController::class, 'update'])
        ->name('teams.update');
    Route::delete('/teams/{team}', [TeamController::class, 'destroy'])
        ->name('teams.destroy');

    // Projects (create / delete)
    Route::post('/projects', [ProjectController::class, 'store'])
        ->name('projects.store');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])
        ->name('projects.destroy');

    // Tasks (create / complete / delete)
    Route::post('/tasks', [TaskController::class, 'store'])
        ->name('tasks.store');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])
        ->name('tasks.destroy');
});

require __DIR__.'/auth.php';
