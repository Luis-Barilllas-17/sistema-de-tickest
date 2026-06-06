<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyArea;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('El driver pdo_sqlite no esta disponible en este entorno de pruebas.');
        }

        parent::setUp();
    }

    public function test_admin_views_only_show_their_company_data(): void
    {
        $tenantA = $this->tenant('A');
        $tenantB = $this->tenant('B', 'Foreign Ticket Hidden', 'B-HIDDEN-001', 'foreign-hidden@example.test');

        $this->actingAs($tenantA['admin'])
            ->get('/panel')
            ->assertOk()
            ->assertSeeText('Own Ticket A')
            ->assertDontSeeText('Foreign Ticket Hidden')
            ->assertDontSeeText('B-HIDDEN-001')
            ->assertDontSeeText('foreign-hidden@example.test');

        $this->actingAs($tenantA['admin'])
            ->get('/tickets')
            ->assertOk()
            ->assertSeeText('Own Ticket A')
            ->assertDontSeeText('Foreign Ticket Hidden');

        $this->actingAs($tenantA['admin'])
            ->get('/usuarios')
            ->assertOk()
            ->assertSeeText('admin-a@example.test')
            ->assertDontSeeText('foreign-hidden@example.test');

        $this->actingAs($tenantA['admin'])
            ->get('/inventario')
            ->assertOk()
            ->assertSeeText('A-OWN-001')
            ->assertDontSeeText('B-HIDDEN-001');

        $this->actingAs($tenantA['admin'])
            ->get('/reportes')
            ->assertOk()
            ->assertDontSeeText('Foreign Ticket Hidden');

        $this->actingAs($tenantA['admin'])
            ->get(route('tickets.show', $tenantB['ticket']))
            ->assertNotFound();
    }

    public function test_technician_and_user_views_are_isolated_by_company_and_assignment(): void
    {
        $tenantA = $this->tenant('A');
        $this->tenant('B', 'Foreign Ticket Hidden', 'B-HIDDEN-001', 'foreign-hidden@example.test');

        foreach (['/panel', '/tickets', '/tecnico/calendario', '/inventario', '/tecnico/soluciones'] as $path) {
            $this->actingAs($tenantA['tech'])
                ->get($path)
                ->assertOk()
                ->assertDontSeeText('Foreign Ticket Hidden')
                ->assertDontSeeText('B-HIDDEN-001')
                ->assertDontSeeText('foreign-hidden@example.test');
        }

        foreach (['/usuario/tickets/nuevo', '/usuario/tickets', '/panel'] as $path) {
            $this->actingAs($tenantA['user'])
                ->get($path)
                ->assertOk()
                ->assertDontSeeText('Foreign Ticket Hidden')
                ->assertDontSeeText('B-HIDDEN-001')
                ->assertDontSeeText('foreign-hidden@example.test');
        }
    }

    private function tenant(string $suffix, ?string $ticketSubject = null, ?string $equipmentCode = null, ?string $userEmail = null): array
    {
        $company = Company::create([
            'name' => 'Tenant '.$suffix,
            'legal_name' => 'Tenant '.$suffix.' S.A.',
            'trade_name' => 'Tenant '.$suffix,
            'company_type' => 'sociedad',
            'slug' => 'tenant-'.strtolower($suffix),
            'contact_email' => 'admin-'.strtolower($suffix).'@example.test',
            'color_palette' => 'custom',
            'primary_color' => '#1f7aff',
            'secondary_color' => '#00d1ff',
            'default_theme_mode' => 'dark',
            'is_active' => true,
        ]);

        CompanyArea::create([
            'company_id' => $company->id,
            'name' => 'Soporte '.$suffix,
        ]);

        $admin = User::create([
            'company_id' => $company->id,
            'name' => 'Admin '.$suffix,
            'email' => 'admin-'.strtolower($suffix).'@example.test',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $tech = User::create([
            'company_id' => $company->id,
            'created_by_id' => $admin->id,
            'name' => 'Tech '.$suffix,
            'email' => 'tech-'.strtolower($suffix).'@example.test',
            'password' => 'Password123',
            'role' => 'tecnico',
            'area' => 'Soporte '.$suffix,
            'is_active' => true,
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'created_by_id' => $admin->id,
            'name' => 'User '.$suffix,
            'email' => $userEmail ?? 'user-'.strtolower($suffix).'@example.test',
            'password' => 'Password123',
            'role' => 'usuario',
            'area' => 'Soporte '.$suffix,
            'is_active' => true,
        ]);

        $equipment = Equipment::create([
            'company_id' => $company->id,
            'code' => $equipmentCode ?? $suffix.'-OWN-001',
            'name' => 'Equipo '.$suffix,
            'type' => 'Laptop',
            'area' => 'Soporte '.$suffix,
            'assigned_to' => $user->name,
            'status' => 'activo',
        ]);

        $ticket = Ticket::create([
            'company_id' => $company->id,
            'requester_id' => $user->id,
            'assignee_id' => $tech->id,
            'equipment_id' => $equipment->id,
            'code' => 'TK-'.$company->id.'-00001',
            'subject' => $ticketSubject ?? 'Own Ticket '.$suffix,
            'description' => 'Ticket for tenant '.$suffix,
            'category' => 'Incidente',
            'area' => 'Soporte '.$suffix,
            'phone' => '5555-0000',
            'request_type' => 'incidente',
            'priority' => 'media',
            'status' => 'asignado',
            'sla_due_at' => now()->addDay(),
        ]);

        return compact('company', 'admin', 'tech', 'user', 'equipment', 'ticket');
    }
}
