<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN_SLUG = 'administrador-geral';

    public const ADMIN_ONLY_PERMISSIONS = ['users.create', 'users.update', 'users.activate'];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function isAdministrator(): bool
    {
        return $this->is_active && $this->slug === self::ADMIN_SLUG;
    }

    public function allowsPermission(string $slug): bool
    {
        return ! in_array($slug, self::ADMIN_ONLY_PERMISSIONS, true) || $this->isAdministrator();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')
            ->withPivot('created_at');
    }
}
