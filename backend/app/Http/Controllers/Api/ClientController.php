<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeClientStatusRequest;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    public function __construct(private readonly ClientService $clients)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return ClientResource::collection($this->clients->list($request->query()));
    }

    public function show(Client $client): ClientResource
    {
        return new ClientResource($this->clients->show($client->id));
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = $this->clients->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Cliente cadastrado com sucesso.',
            'data' => (new ClientResource($client))->resolve($request),
        ], 201);
    }

    public function update(UpdateClientRequest $request, Client $client): ClientResource
    {
        return new ClientResource($this->clients->update($client, $request->validated(), $request->user()));
    }

    public function status(ChangeClientStatusRequest $request, Client $client): ClientResource
    {
        return new ClientResource(
            $this->clients->changeStatus($client, $request->string('status')->toString(), $request->user())
        );
    }

    public function destroy(Request $request, Client $client): JsonResponse
    {
        $this->clients->delete($client, $request->user());

        return response()->json(null, 204);
    }
}
