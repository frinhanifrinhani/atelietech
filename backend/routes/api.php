<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProcessStageController;
use App\Http\Controllers\Api\ProfileAvatarController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\RolePermissionController;
use App\Http\Controllers\Api\SubtaskController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskWorkflowStageController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WhatsAppContactController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (): array => [
    'name' => 'Atelie Tech API',
    'version' => 'v1',
    'status' => 'ok',
]);

Route::post('contact/whatsapp', WhatsAppContactController::class)->middleware('throttle:5,1,whatsapp-contact');

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1,auth-login');
Route::post('auth/forgot-password', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:5,1,auth-forgot-password');
Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1,auth-reset-password');
Route::post('auth/first-access', [AuthController::class, 'firstAccess'])->middleware('throttle:10,1,auth-first-access');
Route::post('auth/first-access/resend', [AuthController::class, 'resendFirstAccess'])->middleware('throttle:5,1,auth-first-access-resend');

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::put('auth/change-password', [AuthController::class, 'changePassword']);

    Route::middleware(['password.changed', 'project.access', 'project.active'])->group(function (): void {
        Route::post('auth/profile/avatar', [ProfileAvatarController::class, 'update'])->middleware('throttle:10,1');
        Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view');
        Route::get('role-permissions', [RolePermissionController::class, 'index']);
        Route::put('role-permissions/{role}', [RolePermissionController::class, 'update'])->whereNumber('role');
        Route::get('roles', [RoleController::class, 'index'])->middleware('permission:users.view,users.create,users.update');

        Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view');
        Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create');
        Route::get('users/{user}/projects', [\App\Http\Controllers\Api\UserProjectController::class, 'index'])->middleware(['permission:users.view', 'permission:users.projects']);
        Route::post('users/{user}/projects', [\App\Http\Controllers\Api\UserProjectController::class, 'store'])->middleware(['permission:users.view', 'permission:users.projects']);
        Route::delete('users/{user}/projects/{project}', [\App\Http\Controllers\Api\UserProjectController::class, 'destroy'])->middleware(['permission:users.view', 'permission:users.projects']);
        Route::get('users/{user}', [UserController::class, 'show'])->middleware('permission:users.view');
        Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])->middleware('permission:users.update');
        Route::patch('users/{user}/status', [UserController::class, 'status'])->middleware('permission:users.activate');

        Route::get('clients', [ClientController::class, 'index'])->middleware('permission:clients.view');
        Route::post('clients', [ClientController::class, 'store'])->middleware('permission:clients.create');
        Route::get('clients/{client}', [ClientController::class, 'show'])->middleware('permission:clients.view');
        Route::match(['put', 'patch'], 'clients/{client}', [ClientController::class, 'update'])->middleware('permission:clients.update');
        Route::patch('clients/{client}/status', [ClientController::class, 'status'])->middleware('permission:clients.inactivate');
        Route::delete('clients/{client}', [ClientController::class, 'destroy'])->middleware('permission:clients.delete');

        Route::get('projects', [ProjectController::class, 'index'])->middleware('permission:projects.view');
        Route::get('projects/{project}/tasks/kanban', [TaskController::class, 'kanban'])->middleware('permission:tasks.view');
        Route::get('projects/{project}/sprints', [\App\Http\Controllers\Api\SprintController::class, 'index'])->middleware(['permission:projects.view', 'permission:sprints.view']);
        Route::get('projects/{project}/sprints/{sprint}/history', [\App\Http\Controllers\Api\SprintController::class, 'history'])->middleware(['permission:projects.view', 'permission:sprints.view', 'permission:sprints.history', 'permission:tasks.view']);
        Route::get('projects/{project}/sprints/{sprint}/movements', [\App\Http\Controllers\Api\MovementHistoryController::class, 'sprint'])->middleware(['permission:projects.view', 'permission:sprints.view', 'permission:sprints.history']);
        Route::get('projects/{project}/task-sprints', [\App\Http\Controllers\Api\SprintController::class, 'taskOptions'])->middleware(['permission:projects.view', 'permission:tasks.create,tasks.update']);
        Route::post('projects/{project}/sprints', [\App\Http\Controllers\Api\SprintController::class, 'store'])->middleware('permission:sprints.create');
        Route::patch('projects/{project}/sprints/{sprint}', [\App\Http\Controllers\Api\SprintController::class, 'update'])->middleware('permission:sprints.update');
        Route::patch('projects/{project}/sprints/{sprint}/status', [\App\Http\Controllers\Api\SprintController::class, 'status'])->middleware('permission:sprints.start,sprints.finish');
        Route::get('projects/{project}/task-assignees', [\App\Http\Controllers\Api\ProjectParticipantController::class, 'taskAssignees'])->middleware(['permission:projects.view', 'permission:tasks.create,tasks.assign,subtasks.create,subtasks.assign']);
        Route::post('projects', [ProjectController::class, 'store'])->middleware('permission:projects.create');
        Route::get('projects/{project}/participants', [\App\Http\Controllers\Api\ProjectParticipantController::class, 'index'])->middleware(['permission:projects.view', 'permission:projects.participants']);
        Route::get('projects/{project}/participant-candidates', [\App\Http\Controllers\Api\ProjectParticipantController::class, 'candidates'])->middleware(['permission:projects.create', 'permission:projects.participants']);
        Route::post('projects/{project}/participants', [\App\Http\Controllers\Api\ProjectParticipantController::class, 'store'])->middleware(['permission:projects.create', 'permission:projects.participants']);
        Route::delete('projects/{project}/participants/{user}', [\App\Http\Controllers\Api\ProjectParticipantController::class, 'destroy'])->middleware(['permission:projects.create', 'permission:projects.participants']);
        Route::get('projects/{project}', [ProjectController::class, 'show'])->middleware('permission:projects.view');
        Route::get('projects/{project}/status-history', [\App\Http\Controllers\Api\MovementHistoryController::class, 'project'])->middleware(['permission:projects.view', 'permission:projects.history']);
        Route::match(['put', 'patch'], 'projects/{project}', [ProjectController::class, 'update'])->middleware('permission:projects.update');
        Route::patch('projects/{project}/status', [ProjectController::class, 'status'])->middleware('permission:projects.inactivate');
        Route::get('projects/{project}/movements', [ProjectController::class, 'movements'])->middleware(['permission:projects.view', 'permission:projects.history']);
        Route::post('projects/{project}/complete', [ProjectController::class, 'complete'])->middleware('permission:projects.complete');
        Route::post('projects/{project}/cancel', [ProjectController::class, 'cancel'])->middleware('permission:projects.cancel');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->middleware('permission:projects.delete');


        Route::get('task-workflow-stages', [TaskWorkflowStageController::class, 'index'])->middleware('permission:task_workflow_stages.view');
        Route::get('task-workflow-stages/final-statuses', [TaskWorkflowStageController::class, 'finalStatuses'])->middleware('permission:task_workflow_stages.view');
        Route::put('task-workflow-stages/reorder', [TaskWorkflowStageController::class, 'reorder'])->middleware('permission:task_workflow_stages.reorder');
        Route::post('task-workflow-stages', [TaskWorkflowStageController::class, 'store'])->middleware('permission:task_workflow_stages.create');
        Route::get('task-workflow-stages/{taskWorkflowStage}', [TaskWorkflowStageController::class, 'show'])->middleware('permission:task_workflow_stages.view');
        Route::match(['put', 'patch'], 'task-workflow-stages/{taskWorkflowStage}', [TaskWorkflowStageController::class, 'update'])->middleware('permission:task_workflow_stages.update');
        Route::patch('task-workflow-stages/{taskWorkflowStage}/status', [TaskWorkflowStageController::class, 'status'])->middleware('permission:task_workflow_stages.inactivate');

        Route::get('tasks/{task}/subtasks', [SubtaskController::class, 'index'])->middleware('permission:subtasks.view');
        Route::get('tasks/{task}/status-history', [\App\Http\Controllers\Api\MovementHistoryController::class, 'task'])->middleware(['permission:tasks.view', 'permission:tasks.history']);
        Route::post('tasks/{task}/subtasks', [SubtaskController::class, 'store'])->middleware('permission:subtasks.create');
        Route::get('subtasks/{subtask}', [SubtaskController::class, 'show'])->middleware('permission:subtasks.view');
        Route::match(['put', 'patch'], 'subtasks/{subtask}', [SubtaskController::class, 'update'])->middleware('permission:subtasks.update');
        Route::delete('subtasks/{subtask}', [SubtaskController::class, 'destroy'])->middleware('permission:subtasks.delete');
        Route::post('subtasks/{subtask}/complete', [SubtaskController::class, 'complete'])->middleware('permission:subtasks.update');
        Route::post('subtasks/{subtask}/cancel', [SubtaskController::class, 'cancel'])->middleware('permission:subtasks.update');
        Route::post('subtasks/{subtask}/reopen', [SubtaskController::class, 'reopen'])->middleware('permission:subtasks.update');
        Route::put('subtasks/{subtask}/responsible', [SubtaskController::class, 'assignResponsible'])->middleware('permission:subtasks.assign');
        Route::delete('subtasks/{subtask}/responsible', [SubtaskController::class, 'removeResponsible'])->middleware('permission:subtasks.assign');
        Route::post('subtasks/{subtask}/collaborators', [SubtaskController::class, 'addCollaborator'])->middleware('permission:subtasks.assign');
        Route::delete('subtasks/{subtask}/collaborators/{user}', [SubtaskController::class, 'removeCollaborator'])->middleware('permission:subtasks.assign');
        Route::get('tasks/{task}/attachments', [AttachmentController::class, 'index'])->middleware('permission:attachments.view');
        Route::post('tasks/{task}/attachments', [AttachmentController::class, 'store'])->withTrashed()->middleware('permission:attachments.upload');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->middleware('permission:attachments.view');
        Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->middleware('permission:attachments.view');
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->middleware('permission:attachments.delete');
        Route::get('tasks', [TaskController::class, 'index'])->middleware('permission:tasks.view');
        Route::post('tasks', [TaskController::class, 'store'])->middleware('permission:tasks.create');
        Route::get('tasks/{task}', [TaskController::class, 'show'])->middleware('permission:tasks.view');
        Route::match(['put', 'patch'], 'tasks/{task}', [TaskController::class, 'update'])->middleware('permission:tasks.update');
        Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->middleware('permission:tasks.delete');
        Route::post('tasks/{task}/move', [TaskController::class, 'move'])->middleware('permission:tasks.move');
        Route::put('tasks/{task}/responsible', [TaskController::class, 'assignResponsible'])->middleware('permission:tasks.assign');
        Route::delete('tasks/{task}/responsible', [TaskController::class, 'removeResponsible'])->middleware('permission:tasks.assign');
        Route::post('tasks/{task}/collaborators', [TaskController::class, 'addCollaborator'])->middleware('permission:tasks.assign');
        Route::delete('tasks/{task}/collaborators/{user}', [TaskController::class, 'removeCollaborator'])->middleware('permission:tasks.assign');
    });
});
