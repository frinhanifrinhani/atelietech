<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Status;
use App\Models\User;
use App\Repositories\ClientRepository;
use App\Repositories\StatusRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClientService
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly StatusRepository $statuses,
        private readonly AuditLogService $auditLogs,
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 10);
        if (! in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 10;
        }

        return $this->clients->paginate($filters, $perPage);
    }

    public function show(int $id): Client
    {
        $client = $this->clients->find($id);

        abort_if(! $client, 404, 'Cliente nao encontrado.');

        return $client;
    }

    public function create(array $data, ?User $user): Client
    {
        $data = $this->sanitize($data);
        $status = $this->clientStatus(Status::CLIENT_ACTIVE);

        return DB::transaction(function () use ($data, $status, $user): Client {
            $client = $this->clients->create(array_merge($data, [
                'status_id' => $status->id,
                'registered_at' => now(),
            ]));

            $this->auditLogs->record(
                user: $user,
                operation: 'CREATE',
                entityType: 'CLIENT',
                entityId: $client->id,
                previousState: null,
                newState: $this->auditState($client),
            );

            return $client;
        });
    }

    public function update(Client $client, array $data, ?User $user): Client
    {
        $data = $this->sanitize($data);
        unset($data['status_id'], $data['registered_at']);

        return DB::transaction(function () use ($client, $data, $user): Client {
            $before = $this->auditState($client->load('status'));
            $updated = $this->clients->update($client, $data);

            $this->auditLogs->record(
                user: $user,
                operation: 'UPDATE',
                entityType: 'CLIENT',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
            );

            return $updated;
        });
    }

    public function changeStatus(Client $client, string $statusSlug, ?User $user): Client
    {
        $status = $this->clientStatus($statusSlug);

        return DB::transaction(function () use ($client, $status, $user): Client {
            $before = $this->auditState($client->load('status'));
            $updated = $this->clients->update($client, ['status_id' => $status->id]);

            $this->auditLogs->record(
                user: $user,
                operation: 'UPDATE',
                entityType: 'CLIENT',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
                justification: 'Alteracao de status funcional',
            );

            return $updated;
        });
    }

    public function delete(Client $client, ?User $user): void
    {
        DB::transaction(function () use ($client, $user): void {
            $before = $this->auditState($client->load('status'));
            $deleted = $this->clients->softDelete($client);

            $this->auditLogs->record(
                user: $user,
                operation: 'DELETE',
                entityType: 'CLIENT',
                entityId: $deleted->id,
                previousState: $before,
                newState: $this->auditState($deleted),
            );
        });
    }

    private function clientStatus(string $slug): Status
    {
        $status = $this->statuses->findByEntityAndSlug(Status::CLIENT, $slug);

        if (! $status) {
            throw ValidationException::withMessages([
                'status' => ["Status de cliente {$slug} nao encontrado."],
            ]);
        }

        return $status;
    }

    /** @param array<string, mixed> $data */
    private function sanitize(array $data): array
    {
        if (array_key_exists('document_type', $data)) {
            $data['document_type'] = strtoupper((string) $data['document_type']);
        }

        if (array_key_exists('document_number', $data)) {
            $data['document_number'] = preg_replace('/\D+/', '', (string) $data['document_number']);
        }

        if (isset($data['state'])) {
            $data['state'] = strtoupper($data['state']);
        }

        return $data;
    }

    private function auditState(Client $client): array
    {
        return [
            'id' => $client->id,
            'status' => $client->status ? [
                'id' => $client->status->id,
                'entity_type' => $client->status->entity_type,
                'slug' => $client->status->slug,
                'name' => $client->status->name,
            ] : null,
            'company_name' => $client->company_name,
            'document_type' => $client->document_type,
            'document_number' => $client->document_number,
            'phone' => $client->phone,
            'address' => $client->address,
            'postal_code' => $client->postal_code,
            'street' => $client->street,
            'city' => $client->city,
            'state' => $client->state,
            'email' => $client->email,
            'business_area' => $client->business_area,
            'initial_project_summary' => $client->initial_project_summary,
            'registered_at' => $client->registered_at?->toISOString(),
            'deleted_at' => $client->deleted_at?->toISOString(),
        ];
    }
}
