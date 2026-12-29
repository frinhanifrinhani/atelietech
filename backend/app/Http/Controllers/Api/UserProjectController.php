<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserProjectController extends Controller
{
    public function index(User $user)
    {
        $projects = Project::query()->with('client:id,company_name')->orderBy('name')->get(['id', 'name', 'client_id']);
        $linked = DB::table('project_participants')->where('user_id', $user->id)->pluck('project_id')->all();
        return response()->json(['data' => $projects->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'client' => $p->client?->company_name, 'linked' => in_array($p->id, $linked)])]);
    }
    public function store(Request $request, User $user)
    {
        $data = $request->validate(['project_ids' => ['required', 'array', 'min:1'], 'project_ids.*' => ['required', 'integer', 'distinct']]);
        DB::transaction(function () use ($data, $user): void {
            $projects = Project::query()->whereIn('id', $data['project_ids'])->with('status')->orderBy('id')->lockForUpdate()->get();
            if ($projects->count() !== count($data['project_ids'])) throw ValidationException::withMessages(['project_ids' => 'Um ou mais projetos não estão disponíveis.']);
            if ($projects->contains(fn ($project) => $project->status?->slug !== \App\Models\Status::PROJECT_ACTIVE)) throw ValidationException::withMessages(['project_ids' => 'Somente projetos ativos podem receber participantes.']);
            foreach ($projects as $project) $project->participants()->syncWithoutDetaching([$user->id]);
        });
        return $this->index($user);
    }
    public function destroy(User $user, Project $project)
    {
        $project->participants()->detach($user->id);
        return $this->index($user);
    }
}
