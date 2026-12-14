<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('postal_code', 8)->nullable();
            $table->string('street')->nullable();
            $table->string('city', 150)->nullable();
            $table->string('state', 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn(['postal_code', 'street', 'city', 'state']);
        });
    }
};
