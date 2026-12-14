<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("alter table statuses add constraint statuses_entity_type_check check (entity_type in ('CLIENT', 'PROJECT', 'CYCLE', 'TASK', 'SUBTASK'))");
        DB::statement("alter table statuses add constraint statuses_name_not_blank_check check (char_length(trim(name)) > 0)");
        DB::statement("alter table statuses add constraint statuses_slug_not_blank_check check (char_length(trim(slug)) > 0)");

        DB::statement("alter table clients add constraint clients_document_type_check check (document_type in ('CPF', 'CNPJ'))");
        DB::statement("alter table clients add constraint clients_document_number_length_check check ((document_type = 'CPF' and char_length(document_number) = 11) or (document_type = 'CNPJ' and char_length(document_number) = 14))");
        DB::statement("alter table clients add constraint clients_company_name_not_blank_check check (char_length(trim(company_name)) > 0)");

        DB::statement("alter table audit_logs add constraint audit_logs_operation_not_blank_check check (char_length(trim(operation)) > 0)");
        DB::statement("alter table audit_logs add constraint audit_logs_entity_type_not_blank_check check (char_length(trim(entity_type)) > 0)");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('alter table audit_logs drop constraint if exists audit_logs_entity_type_not_blank_check');
        DB::statement('alter table audit_logs drop constraint if exists audit_logs_operation_not_blank_check');

        DB::statement('alter table clients drop constraint if exists clients_company_name_not_blank_check');
        DB::statement('alter table clients drop constraint if exists clients_document_number_length_check');
        DB::statement('alter table clients drop constraint if exists clients_document_type_check');

        DB::statement('alter table statuses drop constraint if exists statuses_slug_not_blank_check');
        DB::statement('alter table statuses drop constraint if exists statuses_name_not_blank_check');
        DB::statement('alter table statuses drop constraint if exists statuses_entity_type_check');
    }
};
