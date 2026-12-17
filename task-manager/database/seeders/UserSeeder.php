<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('taskmanager.seed_admin.email');
        $password = config('taskmanager.seed_admin.password');

        // Never create shared, well-known demo credentials during a normal seed.
        if (!$email || !$password) {
            return;
        }

        if (strlen($password) < 16) {
            throw new RuntimeException('TASK_MANAGER_SEED_ADMIN_PASSWORD must be at least 16 characters.');
        }

        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => 'Task Manager Admin',
                'password' => Hash::make($password),
            ]
        );

        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->roles()->sync([$adminRole->id]);
    }
}
