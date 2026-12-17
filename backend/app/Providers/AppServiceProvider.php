<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Scoped queries cover lists, Kanban, and dashboard aggregates.
        \App\Models\Project::addGlobalScope('visible_to_user', function ($query): void {
            \App\Services\ProjectAccess::restrict($query, request()->user());
        });
        \App\Models\Task::addGlobalScope('visible_project', function ($query): void {
            $user = request()->user();
            if ($user && ! $user->hasPermission('projects.create')) {
                $query->whereHas('project', fn ($project) => \App\Services\ProjectAccess::restrict($project, $user));
            }
        });
    }
}
