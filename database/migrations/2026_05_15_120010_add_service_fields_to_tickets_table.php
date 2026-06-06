<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('equipment_id')->nullable()->after('assignee_id')->constrained('equipment')->nullOnDelete();
            $table->string('area')->nullable()->after('category');
            $table->string('phone')->nullable()->after('area');
            $table->string('request_type')->default('incidente')->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('equipment_id');
            $table->dropColumn(['area', 'phone', 'request_type']);
        });
    }
};
