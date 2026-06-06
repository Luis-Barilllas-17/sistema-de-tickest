<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technician_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 140);
            $table->text('description')->nullable();
            $table->timestamp('scheduled_at');
            $table->string('status', 30)->default('pendiente');
            $table->timestamps();

            $table->index(['company_id', 'technician_id', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_tasks');
    }
};
