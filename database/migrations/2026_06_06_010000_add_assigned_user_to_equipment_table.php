<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('equipment', 'assigned_user_id')) {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->unsignedBigInteger('assigned_user_id')->nullable()->after('assigned_to')->index();
            });
        }

        $this->backfillAssignedUsers();
        $this->seedAssignedEquipment();
    }

    public function down(): void
    {
        if (Schema::hasColumn('equipment', 'assigned_user_id')) {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->dropIndex(['assigned_user_id']);
                $table->dropColumn('assigned_user_id');
            });
        }
    }

    private function backfillAssignedUsers(): void
    {
        DB::table('equipment')
            ->whereNull('assigned_user_id')
            ->whereNotNull('assigned_to')
            ->orderBy('id')
            ->get()
            ->each(function (object $equipment): void {
                $assignedTo = trim((string) $equipment->assigned_to);

                if ($assignedTo === '') {
                    return;
                }

                $user = DB::table('users')
                    ->where('company_id', $equipment->company_id)
                    ->where('role', 'usuario')
                    ->where(function ($query) use ($assignedTo): void {
                        $query->where('name', $assignedTo)->orWhere('email', $assignedTo);
                    })
                    ->first();

                if ($user) {
                    DB::table('equipment')->where('id', $equipment->id)->update([
                        'assigned_user_id' => $user->id,
                        'assigned_to' => $user->name,
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    private function seedAssignedEquipment(): void
    {
        $companies = DB::table('companies')->select('id')->get();

        foreach ($companies as $company) {
            $users = DB::table('users')
                ->where('company_id', $company->id)
                ->where('role', 'usuario')
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            if ($users->isEmpty()) {
                continue;
            }

            $rows = [
                ['EQ-011', 'Laptop Lenovo ThinkPad E14', 'Computadora', 'Soporte'],
                ['EQ-012', 'Monitor Samsung 24 pulgadas', 'Monitor', 'Ventas'],
                ['EQ-013', 'Impresora Epson EcoTank', 'Impresora', 'Contabilidad'],
                ['EQ-014', 'Telefono IP Grandstream', 'Telefono IP', 'Recursos Humanos'],
                ['EQ-015', 'Tablet Samsung Galaxy Tab', 'Tablet', 'Gerencia'],
                ['EQ-016', 'Docking Station USB-C', 'Periferico', 'Soporte'],
                ['EQ-017', 'Laptop HP ProBook 440', 'Computadora', 'Ventas'],
                ['EQ-018', 'Licencia Adobe Acrobat', 'Licencia', 'Contabilidad'],
                ['EQ-019', 'Camara Logitech C920', 'Periferico', 'Recursos Humanos'],
                ['EQ-020', 'Router TP-Link Omada', 'Router', 'Sistemas'],
            ];

            foreach ($rows as $index => $row) {
                $user = $users[$index % $users->count()];

                DB::table('equipment')->updateOrInsert(
                    ['company_id' => $company->id, 'code' => $row[0]],
                    [
                        'name' => $row[1],
                        'type' => $row[2],
                        'area' => $user->area ?: $row[3],
                        'assigned_to' => $user->name,
                        'assigned_user_id' => $user->id,
                        'status' => 'activo',
                        'notes' => 'Equipo demo asignado a '.Str::limit($user->name, 80, ''),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
};
