<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->string('session_id', 64);
            $table->string('name', 100);
            $table->string('path', 2048)->nullable();
            $table->string('referrer_host')->nullable();
            $table->json('properties')->nullable();
            $table->char('ip_hash', 64);
            $table->string('browser', 50)->nullable();
            $table->string('os', 50)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('city', 100)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('received_at');

            $table->index(['project_id', 'occurred_at']);
            $table->index(['project_id', 'name', 'occurred_at']);
            $table->index(['project_id', 'ip_hash', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
