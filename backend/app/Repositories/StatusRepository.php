<?php

namespace App\Repositories;

use App\Models\Status;

class StatusRepository
{
    public function findByEntityAndSlug(string $entityType, string $slug): ?Status
    {
        return Status::query()
            ->where('entity_type', $entityType)
            ->where('slug', $slug)
            ->first();
    }
}
