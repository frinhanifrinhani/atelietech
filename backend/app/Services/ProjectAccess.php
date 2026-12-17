<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ProjectAccess
{
    public static function restrict(Builder $query, ?User $user): void
    {
        if ($user && ! $user->hasPermission('projects.create')) {
            $query->whereHas('participants', fn (Builder $participants) => $participants->where('users.id', $user->id));
        }
    }

    public static function allows(?User $user, ?Project $project): bool
    {
        return $user && $project && ($user->hasPermission('projects.create') || $project->participants()->where('users.id', $user->id)->exists());
    }
}
