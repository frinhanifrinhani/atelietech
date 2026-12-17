<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Permission;
use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Role;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskWorkflowStage;
use App\Models\User;
use Database\Seeders\ProcessStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\TaskWorkflowStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            StatusSeeder::class,
            ProcessStageSeeder::class,
            TaskWorkflowStageSeeder::class,
        ]);

        config(['attachments.disk' => 'attachments-test']);
        config(['filesystems.disks.attachments-test' => [
            'driver' => 'local',
            'root' => storage_path('framework/testing/disks/attachments-test'),
            'throw' => false,
        ]]);
        Storage::fake('attachments-test');
    }

    public function test_attachments_table_has_expected_columns_and_relationships(): void
    {
        $this->assertTrue(Schema::hasTable('attachments'));

        foreach ([
            'id', 'task_id', 'original_name', 'stored_name', 'path', 'disk', 'mime_type',
            'extension', 'size', 'uploaded_by_user_id', 'created_at', 'updated_at', 'deleted_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('attachments', $column), "Coluna attachments.{$column} nao encontrada.");
        }
    }

    public function test_file_can_be_uploaded_listed_shown_and_audited_without_exposing_storage_path(): void
    {
        $admin = $this->createUser('administrador-geral');
        $task = $this->createTask($this->createProject());
        $file = UploadedFile::fake()->createWithContent('requisitos.pdf', '%PDF-1.4 conteudo');

        $response = $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => $file])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'requisitos.pdf')
            ->assertJsonPath('data.extension', 'pdf')
            ->assertJsonPath('data.uploaded_by.id', $admin->id)
            ->assertJsonMissingPath('data.path')
            ->assertJsonMissingPath('data.stored_name')
            ->assertJsonMissingPath('data.disk');

        $attachment = Attachment::query()->firstOrFail();
        $this->assertSame($task->id, $attachment->task_id);
        $this->assertSame($admin->id, $attachment->uploaded_by_user_id);
        $this->assertNotSame('requisitos.pdf', $attachment->stored_name);
        $this->assertStringStartsWith("tasks/{$task->id}/attachments/", $attachment->path);
        Storage::disk('attachments-test')->assertExists($attachment->path);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/tasks/{$task->id}/attachments")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $response->json('data.id'));

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/attachments/{$attachment->id}")
            ->assertOk()
            ->assertJsonPath('data.original_name', 'requisitos.pdf')
            ->assertJsonMissingPath('data.path');

        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'UPLOAD',
            'entity_type' => 'ATTACHMENT',
            'entity_id' => $attachment->id,
        ]);
    }

    public function test_upload_rejects_large_disallowed_executable_controlled_fields_and_soft_deleted_task(): void
    {
        $admin = $this->createUser('administrador-geral');
        $task = $this->createTask($this->createProject());

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf')])
            ->assertUnprocessable()
            ->assertInvalid('file');

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('script.exe', 1, 'application/x-msdownload')])
            ->assertUnprocessable()
            ->assertInvalid('file');

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", [
                'file' => UploadedFile::fake()->create('requisitos.pdf', 1, 'application/pdf'),
                'path' => 'malicioso',
                'disk' => 'public',
                'stored_name' => 'arquivo.pdf',
                'uploaded_by_user_id' => $admin->id + 10,
            ])
            ->assertUnprocessable()
            ->assertInvalid(['path', 'disk', 'stored_name', 'uploaded_by_user_id']);

        $task->delete();

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('requisitos.pdf', 1, 'application/pdf')])
            ->assertUnprocessable()
            ->assertInvalid('task_id');
    }

    public function test_permissions_are_enforced_for_list_upload_download_and_delete(): void
    {
        $task = $this->createTask($this->createProject());
        $attachment = $this->createAttachment($task);

        $this->getJson("/api/v1/tasks/{$task->id}/attachments")->assertUnauthorized();
        $this->postJson("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('requisitos.pdf', 1, 'application/pdf')])->assertUnauthorized();
        $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertUnauthorized();
        $this->deleteJson("/api/v1/attachments/{$attachment->id}")->assertUnauthorized();

        $this->actingAs($this->createUserWithPermission('tasks.view'), 'sanctum')
            ->getJson("/api/v1/tasks/{$task->id}/attachments")
            ->assertForbidden();

        $this->actingAs($this->createUserWithPermission('attachments.view'), 'sanctum')
            ->getJson("/api/v1/tasks/{$task->id}/attachments")
            ->assertOk();

        $this->actingAs($this->createUserWithPermission('attachments.upload'), 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('layout.png', 1, 'image/png')])
            ->assertCreated();

        $this->actingAs($this->createUserWithPermission('attachments.delete'), 'sanctum')
            ->deleteJson("/api/v1/attachments/{$attachment->id}")
            ->assertNoContent();
    }

    public function test_download_uses_original_name_and_handles_missing_physical_file(): void
    {
        $viewer = $this->createUserWithPermission('attachments.view');
        $task = $this->createTask($this->createProject());
        $task->project->participants()->attach($viewer->id);
        $attachment = $this->createAttachment($task, ['original_name' => 'Relatorio final.pdf']);

        $this->actingAs($viewer, 'sanctum')
            ->get("/api/v1/attachments/{$attachment->id}/download")
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="Relatorio final.pdf"');

        Storage::disk('attachments-test')->delete($attachment->path);

        $this->actingAs($viewer, 'sanctum')
            ->get("/api/v1/attachments/{$attachment->id}/download")
            ->assertNotFound();
    }

    public function test_soft_delete_hides_attachment_keeps_metadata_and_physical_file(): void
    {
        $admin = $this->createUser('administrador-geral');
        $task = $this->createTask($this->createProject());
        $attachment = $this->createAttachment($task);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/attachments/{$attachment->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('attachments', ['id' => $attachment->id]);
        Storage::disk('attachments-test')->assertExists($attachment->path);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/tasks/{$task->id}/attachments")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('attachments', [
            'id' => $attachment->id,
            'original_name' => $attachment->original_name,
            'path' => $attachment->path,
        ]);
        $this->assertDatabaseHas('audit_logs', ['operation' => 'DELETE', 'entity_type' => 'ATTACHMENT', 'entity_id' => $attachment->id]);
    }

    public function test_duplicate_original_names_and_path_traversal_do_not_control_physical_path(): void
    {
        $admin = $this->createUser('administrador-geral');
        $task = $this->createTask($this->createProject());

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('requisitos.pdf', 1, 'application/pdf')])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('requisitos.pdf', 1, 'application/pdf')])
            ->assertCreated();

        $attachments = Attachment::query()->orderBy('id')->get();
        $this->assertCount(2, $attachments);
        $this->assertSame('requisitos.pdf', $attachments[0]->original_name);
        $this->assertSame('requisitos.pdf', $attachments[1]->original_name);
        $this->assertNotSame($attachments[0]->stored_name, $attachments[1]->stored_name);
        $this->assertNotSame($attachments[0]->path, $attachments[1]->path);

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('../../arquivo.pdf', 1, 'application/pdf')])
            ->assertCreated();

        $malicious = Attachment::query()->latest('id')->firstOrFail();
        $this->assertStringStartsWith("tasks/{$task->id}/attachments/", $malicious->path);
        $this->assertStringNotContainsString('..', $malicious->path);
    }

    private function createAttachment(Task $task, array $attributes = []): Attachment
    {
        $path = $attributes['path'] ?? "tasks/{$task->id}/attachments/".fake()->uuid().'.pdf';
        Storage::disk('attachments-test')->put($path, 'conteudo');

        return Attachment::query()->create(array_merge([
            'task_id' => $task->id,
            'original_name' => 'requisitos.pdf',
            'stored_name' => basename($path),
            'path' => $path,
            'disk' => 'attachments-test',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size' => 8,
            'uploaded_by_user_id' => null,
        ], $attributes));
    }

    private function createTask(Project $project, array $attributes = []): Task
    {
        $initialStage = TaskWorkflowStage::query()->where('is_initial', true)->firstOrFail();

        return Task::query()->create(array_merge([
            'task_code' => 'TASK-'.fake()->unique()->numerify('######'),
            'project_id' => $project->id,
            'process_stage_id' => $project->current_process_stage_id,
            'iteration_number' => $project->iteration_number,
            'current_workflow_stage_id' => $initialStage->id,
            'status_id' => Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_OPEN)->value('id'),
            'responsible_user_id' => null,
            'title' => 'Tarefa existente',
            'description' => 'Descricao.',
            'opened_at' => now(),
            'due_date' => null,
            'started_at' => null,
            'completed_at' => null,
            'created_by_user_id' => null,
        ], $attributes));
    }

    private function createProject(array $attributes = []): Project
    {
        return Project::query()->create(array_merge([
            'client_id' => $this->createClient()->id,
            'status_id' => Status::query()->where('entity_type', Status::PROJECT)->where('slug', Status::PROJECT_ACTIVE)->value('id'),
            'current_process_stage_id' => ProcessStage::query()->orderBy('sort_order')->orderBy('id')->value('id'),
            'iteration_number' => 1,
            'name' => 'Projeto Existente',
            'description' => 'Descricao.',
        ], $attributes));
    }

    private function createClient(array $attributes = []): Client
    {
        return Client::query()->create(array_merge([
            'status_id' => Status::query()->where('entity_type', Status::CLIENT)->where('slug', Status::CLIENT_ACTIVE)->value('id'),
            'company_name' => fake()->unique()->company(),
            'document_type' => 'CPF',
            'document_number' => (string) fake()->unique()->numerify('###########'),
            'email' => fake()->unique()->safeEmail(),
            'registered_at' => now(),
        ], $attributes));
    }

    private function createUser(string $roleSlug, array $attributes = []): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create(array_merge([
            'role_id' => $role->id,
            'name' => 'Usuario Teste',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
        ], $attributes));
    }

    private function createUserWithPermission(string $permissionSlug): User
    {
        $role = Role::query()->create([
            'name' => "Perfil {$permissionSlug}",
            'slug' => str_replace('.', '-', $permissionSlug).'-'.fake()->unique()->numberBetween(1000, 9999),
            'is_active' => true,
        ]);

        $permission = Permission::query()->where('slug', $permissionSlug)->firstOrFail();
        $role->permissions()->sync([$permission->id]);

        $user = $this->createUser($role->slug);
        foreach (Project::withoutGlobalScopes()->get() as $project) {
            $project->participants()->syncWithoutDetaching([$user->id]);
        }
        return $user;
    }
}
