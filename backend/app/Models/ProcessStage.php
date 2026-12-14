<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcessStage extends Model
{
    protected $fillable = [
        'name',
        'description',
        'sort_order',
        'is_active',
        'require_completed_tasks',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'require_completed_tasks' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function currentProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'current_process_stage_id');
    }

    public function projectMovementsFrom(): HasMany
    {
        return $this->hasMany(ProjectStageMovement::class, 'from_process_stage_id');
    }

    public function projectMovementsTo(): HasMany
    {
        return $this->hasMany(ProjectStageMovement::class, 'to_process_stage_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
