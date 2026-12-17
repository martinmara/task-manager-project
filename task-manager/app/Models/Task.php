<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;

class Task extends Model {
    use HasFactory;

    protected $fillable = ['title', 'description', 'project_id', 'user_id', 'status', 'due_date', 'comments'];
    protected $casts = [
        'due_date' => 'date:Y-m-d',
    ];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin()
            ? $query
            : $query->where('user_id', $user->getKey());
    }

    public function project() {
        return $this->belongsTo(Project::class);
    }

    public function user() {
        return $this->belongsTo(User::class);
    }
}
