<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    public const CLIENT = 'CLIENT';
    public const CLIENT_ACTIVE = 'ATIVO';
    public const CLIENT_INACTIVE = 'INATIVO';
    public const PROJECT = 'PROJECT';
    public const PROJECT_ACTIVE = 'ATIVO';
    public const PROJECT_COMPLETED = 'CONCLUIDO';
    public const PROJECT_CANCELED = 'CANCELADO';
    public const PROJECT_INACTIVE = 'INATIVO';
    public const TASK = 'TASK';
    public const TASK_OPEN = 'ABERTA';
    public const TASK_IN_PROGRESS = 'EM_ANDAMENTO';
    public const TASK_COMPLETED = 'CONCLUIDA';
    public const TASK_CANCELED = 'CANCELADA';
    public const SUBTASK = 'SUBTASK';
    public const SUBTASK_PENDING = 'PENDENTE';
    public const SUBTASK_COMPLETED = 'CONCLUIDA';
    public const SUBTASK_CANCELED = 'CANCELADA';

    protected $fillable = [
        'entity_type',
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function finalTaskWorkflowStages(): HasMany
    {
        return $this->hasMany(TaskWorkflowStage::class, 'final_status_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class);
    }
}
