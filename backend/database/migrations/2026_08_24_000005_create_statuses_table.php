<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statuses', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 30);
            $table->string('name', 100);
            $table->string('slug', 60);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['entity_type', 'slug']);
            $table->index('entity_type');
            $table->index('slug');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
