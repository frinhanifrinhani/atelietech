<?php

namespace Database\Seeders;

use App\Models\ProcessStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProcessStageSeeder extends Seeder
{
    private const STAGES = [
        ['name' => 'Planejamento', 'description' => 'Etapa destinada ao levantamento e planejamento inicial do projeto.'],
        ['name' => 'Diagnóstico', 'description' => 'Etapa destinada ao entendimento do contexto e diagnóstico da necessidade.'],
        ['name' => 'Design', 'description' => 'Etapa destinada ao desenho da solução e experiência.'],
        ['name' => 'Implementação', 'description' => 'Etapa destinada ao desenvolvimento da solução.'],
        ['name' => 'Implantação', 'description' => 'Etapa destinada à entrega e entrada em operação.'],
        ['name' => 'Evolução', 'description' => 'Etapa destinada a melhorias e evoluções planejadas.'],
        ['name' => 'Manutenção', 'description' => 'Etapa destinada a ajustes e sustentação.'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::STAGES as $index => $stage) {
                ProcessStage::query()->updateOrCreate(
                    ['name' => $stage['name']],
                    [
                        'description' => $stage['description'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'require_completed_tasks' => false,
                    ],
                );
            }
        });
    }
}
