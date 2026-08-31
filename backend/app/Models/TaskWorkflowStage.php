<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaskWorkflowStage extends Model
{
    protected $fillable = [
        'name',
        'description',
        'sort_order',
        'is_active',
        'is_initial',
        'is_final',
        'final_status_id',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_initial' => 'boolean',
            'is_final' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function finalStatus(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'final_status_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'current_workflow_stage_id');
    }

    public function scopeInitial(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('is_initial', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
