<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    
    protected $fillable = [
        'name',
        'email',
        'password',
    ];
    
    public function roles(): BelongsToMany {
        return $this->belongsToMany(Role::class);
    }

    /** Determine admin access from either legacy role storage format. */
    public function isAdmin(): bool
    {
        if (strtolower(trim((string) $this->getAttribute('role'))) === 'admin') {
            return true;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(
                fn (Role $role) => strtolower(trim($role->name)) === 'admin'
            );
        }

        return $this->roles()->whereRaw('LOWER(name) = ?', ['admin'])->exists();
    }
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
public function teams(): HasMany
{
    return $this->hasMany(Team::class, 'user_id');
}

public function memberTeams(): BelongsToMany
{
    return $this->belongsToMany(Team::class, 'team_user');
}
public function projects()
{
    return $this->belongsToMany(Project::class);
}

}
