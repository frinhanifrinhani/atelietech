<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectParticipantController extends Controller
{
    public function taskAssignees(Project $project)
    {
        return response()->json(['data' => User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'is_active'])]);
    }

    public function index(Project $project)
    {
        return response()->json(['data' => $project->participants()->orderBy('name')->get(['users.id', 'users.name', 'users.email', 'users.is_active'])]);
    }

    public function candidates(Project $project)
    {
        return response()->json(['data' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])]);
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate([
            'user_id' => ['required_without:user_ids', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'user_ids' => ['required_without:user_id', 'array', 'min:1'],
            'user_ids.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where('is_active', true)],
        ]);
        $project->participants()->syncWithoutDetaching($data['user_ids'] ?? [$data['user_id']]);
        return $this->index($project);
    }

    public function destroy(Project $project, User $user)
    {
        $project->participants()->detach($user->id);
        return $this->index($project);
    }
}
