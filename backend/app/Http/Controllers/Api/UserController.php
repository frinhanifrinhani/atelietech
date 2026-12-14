<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return UserResource::collection($this->users->list($request->query()));
    }

    public function show(User $user): UserResource
    {
        return new UserResource($this->users->show($user->id));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->validated());

        return response()->json([
            'message' => 'Usuario cadastrado. O link de primeiro acesso foi enviado por e-mail.',
            'data' => (new UserResource($user))->resolve($request),
        ], 201);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        return new UserResource($this->users->update($user, $request->validated()));
    }

    public function status(UpdateUserStatusRequest $request, User $user): UserResource
    {
        return new UserResource(
            $this->users->setActive($user, (bool) $request->validated('is_active'))
        );
    }
}
