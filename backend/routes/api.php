<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (): array => [
    'name' => 'Atelie Tech API',
    'version' => 'v1',
    'status' => 'ok',
]);

Route::post('auth/login', [AuthController::class, 'login']);
Route::post('auth/first-access', [AuthController::class, 'firstAccess']);

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::put('auth/change-password', [AuthController::class, 'changePassword']);

    Route::middleware('password.changed')->group(function (): void {
        Route::get('roles', [RoleController::class, 'index'])->middleware('permission:users.view,users.create,users.update');

        Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view');
        Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create');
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
        Route::post('projects', [ProjectController::class, 'store'])->middleware('permission:projects.create');
        Route::get('projects/{project}', [ProjectController::class, 'show'])->middleware('permission:projects.view');
        Route::match(['put', 'patch'], 'projects/{project}', [ProjectController::class, 'update'])->middleware('permission:projects.update');
        Route::patch('projects/{project}/status', [ProjectController::class, 'status'])->middleware('permission:projects.inactivate');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->middleware('permission:projects.delete');
    });
});
