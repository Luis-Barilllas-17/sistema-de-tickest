<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('request_type', 40);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'request_type']);
        });

        Schema::create('ticket_template_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_template_id')->constrained()->cascadeOnDelete();
            $table->string('label', 120);
            $table->string('name', 120);
            $table->string('type', 30)->default('text');
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['ticket_template_id', 'name']);
        });

        Schema::create('ticket_dynamic_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_template_field_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['ticket_id', 'ticket_template_field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_dynamic_values');
        Schema::dropIfExists('ticket_template_fields');
        Schema::dropIfExists('ticket_templates');
    }
};
