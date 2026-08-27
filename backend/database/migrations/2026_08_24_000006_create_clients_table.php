<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('status_id')->constrained('statuses');
            $table->string('company_name', 200);
            $table->string('document_type', 4);
            $table->string('document_number', 14);
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('email');
            $table->string('business_area', 150)->nullable();
            $table->text('initial_project_summary')->nullable();
            $table->timestampTz('registered_at');
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['document_type', 'document_number']);
            $table->index('status_id');
            $table->index('company_name');
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
