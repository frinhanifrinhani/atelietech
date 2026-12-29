<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('audit_logs')->where('entity_type', 'TASK')->orderBy('id')->chunkById(500, function ($logs): void {
                foreach ($logs as $log) {
                    $updates = [];
                    foreach (['previous_state', 'new_state'] as $column) {
                        if ($log->$column === null) continue;
                        $state = json_decode($log->$column, true, 512, JSON_THROW_ON_ERROR);
                        if (! is_array($state)) continue;
                        if (! array_key_exists('current_workflow_stage_id', $state) && ! array_key_exists('workflow_stage_name', $state)) continue;
                        unset($state['current_workflow_stage_id'], $state['workflow_stage_name']);
                        $updates[$column] = json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                    if ($updates) DB::table('audit_logs')->where('id', $log->id)->update($updates);
                }
            });
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Os campos removidos devem ser restaurados a partir do backup anterior à migração.');
    }
};
