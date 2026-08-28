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
}
