<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $users = User::all();
        return Inertia::render('Dashboard/Users/Index', ['users' => $users]);
        
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'role' => ['required', 'in:admin,employee'],
        ]);

        $user->update(collect($validated)->only(['name', 'email'])->all());
        $roleName = $validated['role'] === 'admin' ? 'admin' : 'user';
        $user->forceFill(['role' => $validated['role']])->save();
        $user->roles()->sync([Role::firstOrCreate(['name' => $roleName])->id]);

        return redirect()->back()->with('message', 'User updated.');
    }
    public function updateRole(Request $request, User $user)
{
    abort_unless($request->user()?->isAdmin(), 403);

    $validated = $request->validate([
        'role_id' => 'required|exists:roles,id',
    ]);

    $role = Role::findOrFail($validated['role_id']);
    $user->roles()->sync([$role->id]);
    $user->forceFill([
        'role' => strtolower($role->name) === 'admin' ? 'admin' : 'employee',
    ])->save();

    return back()->with('success', 'Role updated.');
}


    public function destroy(User $user)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        abort_unless((int) auth()->id() !== (int) $user->id, 403, 'You cannot delete your own account here.');

        $user->delete();
        return redirect()->back()->with('message', 'User deleted.');
    }
}
