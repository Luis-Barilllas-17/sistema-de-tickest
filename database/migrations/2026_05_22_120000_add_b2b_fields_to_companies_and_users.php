<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('name');
            $table->string('trade_name')->nullable()->after('legal_name');
            $table->string('company_type')->default('individual')->after('trade_name');
            $table->string('color_palette')->default('terracotta')->after('plan');
            $table->string('logo_path')->nullable()->after('color_palette');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('created_by_id')->nullable()->after('company_id')->constrained('users')->nullOnDelete();
        });

        DB::table('users')->where('role', 'agente')->update(['role' => 'tecnico']);
        DB::table('users')->whereIn('role', ['supervisor', 'solicitante'])->update(['role' => 'usuario']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_id');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['legal_name', 'trade_name', 'company_type', 'color_palette', 'logo_path']);
        });
    }
};
