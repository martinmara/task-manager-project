<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;

class Project extends Model {
    use HasFactory;

    protected $fillable = ['name', 'description', 'team_id'];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($user) {
            $query->whereHas('team', fn (Builder $teams) => $teams->visibleTo($user))
                ->orWhereHas('tasks', fn (Builder $tasks) =>
                    $tasks->where('user_id', $user->getKey())
                );
        });
    }

    public function team() {
        return $this->belongsTo(Team::class);
    }

    public function tasks()
{
    return $this->hasMany(Task::class);
}
    public function users()
{
    return $this->belongsToMany(User::class);
    
}
// In Project.php
public function user()
{
    return $this->belongsTo(User::class);
}

}
