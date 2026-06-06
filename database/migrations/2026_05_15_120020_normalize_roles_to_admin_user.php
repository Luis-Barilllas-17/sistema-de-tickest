<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['agente', 'supervisor', 'solicitante'])->update(['role' => 'usuario']);
    }

    public function down(): void
    {
        //
    }
};
