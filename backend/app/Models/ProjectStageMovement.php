<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectStageMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'project_id',
        'iteration_number',
        'from_process_stage_id',
        'to_process_stage_id',
        'moved_by_user_id',
        'pending_tasks_count',
        'pending_tasks_justification',
        'moved_at',
    ];

    protected function casts(): array
    {
        return [
            'iteration_number' => 'integer',
            'pending_tasks_count' => 'integer',
            'moved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function fromStage(): BelongsTo
    {
        return $this->belongsTo(ProcessStage::class, 'from_process_stage_id');
    }

    public function toStage(): BelongsTo
    {
        return $this->belongsTo(ProcessStage::class, 'to_process_stage_id');
    }

    public function movedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by_user_id');
    }
}