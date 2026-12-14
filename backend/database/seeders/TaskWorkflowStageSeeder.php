<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\TaskWorkflowStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TaskWorkflowStageSeeder extends Seeder
{
    private const STAGES = [
        [
            'name' => 'Aberta',
            'description' => 'Raia inicial para tarefas recem-criadas.',
            'is_initial' => true,
            'is_final' => false,
            'final_status_slug' => null,
        ],
        [
            'name' => 'Desenvolvimento',
            'description' => 'Raia para tarefas em execucao.',
            'is_initial' => false,
            'is_final' => false,
            'final_status_slug' => null,
        ],
        [
            'name' => 'Teste',
            'description' => 'Raia para validacao das tarefas.',
            'is_initial' => false,
            'is_final' => false,
            'final_status_slug' => null,
        ],
        [
            'name' => 'Concluída',
            'description' => 'Raia final para tarefas concluidas.',
            'is_initial' => false,
            'is_final' => true,
            'final_status_slug' => Status::TASK_COMPLETED,
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            TaskWorkflowStage::query()->where('is_initial', true)->update(['is_initial' => false]);

            foreach (self::STAGES as $index => $stage) {
                $finalStatusId = $stage['final_status_slug']
                    ? Status::query()
                        ->where('entity_type', Status::TASK)
                        ->where('slug', $stage['final_status_slug'])
                        ->value('id')
                    : null;

                TaskWorkflowStage::query()->updateOrCreate(
                    ['name' => $stage['name']],
                    [
                        'description' => $stage['description'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'is_initial' => $stage['is_initial'],
                        'is_final' => $stage['is_final'],
                        'final_status_id' => $finalStatusId,
                    ],
                );
            }
        });
    }
}
