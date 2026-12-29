<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ProjectAssignee
{
    public static function requireActiveParticipant(Project $project, int $userId, string $field): User
    {
        $user = $project->participants()->where('users.id', $userId)->where('users.is_active', true)->first();
        if (! $user) {
            throw ValidationException::withMessages([$field => ['Selecione um participante ativo do projeto.']]);
        }
        return $user;
    }
}
