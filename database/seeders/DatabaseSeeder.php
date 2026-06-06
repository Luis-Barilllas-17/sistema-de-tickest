<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyArea;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::firstOrCreate(
            ['slug' => 'demo-servicios'],
            [
                'name' => 'Demo Servicios',
                'legal_name' => 'Demo Servicios Sociedad Anonima',
                'trade_name' => 'Demo Helpdesk',
                'company_type' => 'sociedad',
                'contact_email' => 'admin@demo.com',
                'color_palette' => 'terracotta',
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'company_id' => $company->id,
                'name' => 'Admin Demo',
                'password' => 'Password123',
                'role' => 'admin',
            ]
        );

        User::whereIn('role', ['agente', 'supervisor', 'solicitante'])->update(['role' => 'usuario']);

        Company::query()->get()->each(fn (Company $company) => $this->seedCompanyWorkspace($company));
    }

    private function seedCompanyWorkspace(Company $company): void
    {
        $areas = collect(['Soporte', 'Contabilidad', 'Recursos Humanos', 'Ventas', 'Gerencia', 'Sistemas']);
        $areas->each(fn (string $area) => CompanyArea::firstOrCreate([
            'company_id' => $company->id,
            'name' => $area,
        ]));

        $slug = Str::slug($company->slug ?: $company->name) ?: 'empresa-'.$company->id;
        $admin = User::where('company_id', $company->id)->where('role', 'admin')->first()
            ?? User::firstOrCreate(
                ['email' => 'admin.'.$slug.'@demo.local'],
                [
                    'company_id' => $company->id,
                    'name' => 'Administrador '.$company->name,
                    'password' => 'Password123',
                    'role' => 'admin',
                    'area' => 'Gerencia',
                ]
            );

        $demoCompany = $company->slug === 'demo-servicios';

        $users = collect([
            ['Usuario Interno', $demoCompany ? 'usuario@demo.com' : 'usuario.empresa'.$company->id.'@demo.local', 'Contabilidad'],
            ['Ana Gomez', 'usuario1.empresa'.$company->id.'@demo.local', 'Ventas'],
            ['Carlos Perez', 'usuario2.empresa'.$company->id.'@demo.local', 'Recursos Humanos'],
        ])->map(fn (array $row) => User::firstOrCreate(
            ['email' => $row[1]],
            [
                'company_id' => $company->id,
                'created_by_id' => $admin->id,
                'name' => $row[0],
                'password' => 'Password123',
                'role' => 'usuario',
                'area' => $row[2],
            ]
        ));

        $technicians = collect([
            ['Tecnico Demo', $demoCompany ? 'tecnico@demo.com' : 'tecnico.empresa'.$company->id.'@demo.local', 'Sistemas'],
            ['Luis Rivera', 'tecnico1.empresa'.$company->id.'@demo.local', 'Soporte'],
            ['Marta Castillo', 'tecnico2.empresa'.$company->id.'@demo.local', 'Sistemas'],
            ['Diego', 'diego.empresa'.$company->id.'@demo.local', 'Soporte'],
        ])->map(fn (array $row) => User::firstOrCreate(
            ['email' => $row[1]],
            [
                'company_id' => $company->id,
                'created_by_id' => $admin->id,
                'name' => $row[0],
                'password' => 'Password123',
                'role' => 'tecnico',
                'area' => $row[2],
            ]
        ));

        User::where('company_id', $company->id)
            ->whereNull('area')
            ->where('role', 'usuario')
            ->update(['area' => 'Soporte']);

        $adminIds = User::where('company_id', $company->id)->where('role', 'admin')->pluck('id');
        Ticket::where('company_id', $company->id)
            ->whereIn('assignee_id', $adminIds)
            ->update(['assignee_id' => $technicians->first()->id]);

        collect([
            ['EQ-001', 'Laptop Dell Latitude', 'Computadora', 'Contabilidad', 0, 'activo'],
            ['EQ-002', 'Impresora HP LaserJet', 'Impresora', 'Contabilidad', 0, 'activo'],
            ['EQ-003', 'Router MikroTik RB4011', 'Router', 'Sistemas', null, 'activo'],
            ['EQ-004', 'Monitor LG UltraWide', 'Monitor', 'Ventas', 1, 'activo'],
            ['EQ-005', 'UPS APC 1500VA', 'UPS', 'Sistemas', null, 'mantenimiento'],
            ['EQ-006', 'Licencia Microsoft 365', 'Licencia', 'Gerencia', 0, 'activo'],
            ['EQ-007', 'Telefono IP Yealink', 'Telefono IP', 'Recursos Humanos', 2, 'activo'],
            ['EQ-008', 'Scanner Canon DR-C225', 'Scanner', 'Soporte', 1, 'activo'],
            ['EQ-009', 'Switch Cisco 24 puertos', 'Switch', 'Sistemas', null, 'activo'],
            ['EQ-010', 'Proyector Epson PowerLite', 'Proyector', 'Gerencia', 2, 'activo'],
            ['EQ-011', 'Laptop Lenovo ThinkPad E14', 'Computadora', 'Soporte', 0, 'activo'],
            ['EQ-012', 'Monitor Samsung 24 pulgadas', 'Monitor', 'Ventas', 1, 'activo'],
            ['EQ-013', 'Impresora Epson EcoTank', 'Impresora', 'Contabilidad', 2, 'activo'],
            ['EQ-014', 'Telefono IP Grandstream', 'Telefono IP', 'Recursos Humanos', 0, 'activo'],
            ['EQ-015', 'Tablet Samsung Galaxy Tab', 'Tablet', 'Gerencia', 1, 'activo'],
            ['EQ-016', 'Docking Station USB-C', 'Periferico', 'Soporte', 2, 'activo'],
            ['EQ-017', 'Laptop HP ProBook 440', 'Computadora', 'Ventas', 0, 'activo'],
            ['EQ-018', 'Licencia Adobe Acrobat', 'Licencia', 'Contabilidad', 1, 'activo'],
            ['EQ-019', 'Camara Logitech C920', 'Periferico', 'Recursos Humanos', 2, 'activo'],
            ['EQ-020', 'Router TP-Link Omada', 'Router', 'Sistemas', null, 'activo'],
        ])->each(function (array $row) use ($company, $users): void {
            $assignedUser = is_int($row[4]) ? $users[$row[4] % $users->count()] : null;

            Equipment::firstOrCreate(
                ['company_id' => $company->id, 'code' => $row[0]],
                [
                    'name' => $row[1],
                    'type' => $row[2],
                    'area' => $row[3],
                    'assigned_to' => $assignedUser?->name,
                    'assigned_user_id' => $assignedUser?->id,
                    'status' => $row[5],
                ]
            );
        });

        $equipment = Equipment::where('company_id', $company->id)->orderBy('code')->first();
        $requester = $users->first();
        $technician = $technicians->first();

        if (Ticket::where('company_id', $company->id)->doesntExist()) {
            collect([
                ['TK-'.$company->id.'-00001', 'No puedo ingresar al sistema de planillas', 'Acceso', 'critica', 'en_proceso', 4, $technician->id],
                ['TK-'.$company->id.'-00002', 'Instalacion de impresora para contabilidad', 'Mantenimiento', 'media', 'pendiente_aprobacion', 48, null],
                ['TK-'.$company->id.'-00003', 'Revision de correo sospechoso', 'Incidente', 'alta', 'en_espera', 12, $technician->id],
            ])->each(function (array $row) use ($company, $admin, $equipment, $requester): void {
                $ticket = Ticket::create([
                    'company_id' => $company->id,
                    'requester_id' => $requester->id,
                    'assignee_id' => $row[6],
                    'equipment_id' => $equipment->id,
                    'code' => $row[0],
                    'subject' => $row[1],
                    'description' => 'Caso de demostracion para validar el flujo completo de registro, asignacion, seguimiento y cierre.',
                    'category' => $row[2],
                    'area' => $requester->area ?? 'Soporte',
                    'phone' => '5555-0000',
                    'request_type' => 'incidente',
                    'priority' => $row[3],
                    'status' => $row[4],
                    'sla_due_at' => now()->addHours($row[5]),
                ]);

                $ticket->comments()->create([
                    'user_id' => $admin->id,
                    'body' => 'Ticket cargado como ejemplo inicial del servicio.',
                ]);
            });
        }
    }
}
