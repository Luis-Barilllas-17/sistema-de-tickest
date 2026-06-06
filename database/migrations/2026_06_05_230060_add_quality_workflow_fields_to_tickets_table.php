<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('template_id')->nullable()->after('equipment_id')->constrained('ticket_templates')->nullOnDelete();
            $table->timestamp('solution_validated_at')->nullable()->after('closed_at');
            $table->foreignId('solution_validated_by')->nullable()->after('solution_validated_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_id');
            $table->dropConstrainedForeignId('solution_validated_by');
            $table->dropColumn('solution_validated_at');
        });
    }
};
