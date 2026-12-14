<?php

namespace App\Repositories;

use App\Models\Client;
use App\Models\Status;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ClientRepository
{
    /** @param array<string, mixed> $filters */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Client::query()->with('status');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $digits = preg_replace('/\D+/', '', $search);
            $needle = mb_strtolower($search);

            $query->where(function ($inner) use ($needle, $digits): void {
                $inner
                    ->whereRaw('LOWER(company_name) LIKE ?', ["%{$needle}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$needle}%"]);

                if ($digits !== '') {
                    $inner->orWhere('document_number', 'like', "%{$digits}%");
                }
            });
        }

        $status = strtoupper(trim((string) ($filters['status'] ?? '')));
        if (in_array($status, [Status::CLIENT_ACTIVE, Status::CLIENT_INACTIVE], true)) {
            $query->whereHas('status', function ($inner) use ($status): void {
                $inner
                    ->where('entity_type', Status::CLIENT)
                    ->where('slug', $status);
            });
        }

        $sort = (string) ($filters['sort'] ?? 'company_name');
        $direction = strtolower((string) ($filters['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['company_name', 'registered_at', 'created_at'];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'company_name';
        }

        return $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function find(int $id): ?Client
    {
        return Client::query()->with('status')->find($id);
    }

    public function create(array $data): Client
    {
        return Client::query()->create($data)->load('status');
    }

    public function update(Client $client, array $data): Client
    {
        $client->fill($data);
        $client->save();

        return $client->load('status');
    }

    public function softDelete(Client $client): Client
    {
        $client->delete();

        return $client->load('status');
    }
}
