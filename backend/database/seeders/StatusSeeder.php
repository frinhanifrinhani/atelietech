<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusSeeder extends Seeder
{
    private const STATUSES = [
        'CLIENT' => [
            'ATIVO' => 'Ativo',
            'INATIVO' => 'Inativo',
        ],
        'PROJECT' => [
            'ATIVO' => 'Ativo',
            'CONCLUIDO' => 'Concluido',
            'CANCELADO' => 'Cancelado',
            'INATIVO' => 'Inativo',
        ],
        'CYCLE' => [
            'EM_ANDAMENTO' => 'Em andamento',
            'CONCLUIDO' => 'Concluido',
            'CANCELADO' => 'Cancelado',
        ],
        'TASK' => [
            'ABERTA' => 'Aberta',
            'EM_ANDAMENTO' => 'Em andamento',
            'CONCLUIDA' => 'Concluida',
            'CANCELADA' => 'Cancelada',
        ],
        'SUBTASK' => [
            'PENDENTE' => 'Pendente',
            'CONCLUIDA' => 'Concluida',
            'CANCELADA' => 'Cancelada',
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::STATUSES as $entityType => $statuses) {
                foreach ($statuses as $slug => $name) {
                    Status::query()->updateOrCreate(
                        ['entity_type' => $entityType, 'slug' => $slug],
                        ['name' => $name, 'is_active' => true],
                    );
                }
            }
        });
    }
}
