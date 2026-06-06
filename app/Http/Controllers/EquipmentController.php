<?php

namespace App\Http\Controllers;

use App\Models\CompanyArea;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use App\Support\AuditsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    use AuditsActivity;

    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isTechnician(), 403);

        return view('equipment.index', [
            'equipment' => Equipment::where('company_id', $request->user()->company_id)
                ->with('assignedUser')
                ->orderBy('code')
                ->get(),
            'canManageInventory' => $request->user()->isAdmin(),
            'areas' => CompanyArea::where('company_id', $request->user()->company_id)
                ->orderBy('name')
                ->get(),
            'assignableUsers' => User::where('company_id', $request->user()->company_id)
                ->where('role', 'usuario')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:120', Rule::exists('company_areas', 'name')->where('company_id', $request->user()->company_id)],
            'assigned_user_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $request->user()->company_id)->where('role', 'usuario')],
            'status' => ['required', 'in:activo,mantenimiento,baja'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'unique' => 'Ese codigo ya existe en el inventario.',
            'assigned_user_id.exists' => 'Selecciona un usuario activo de esta empresa para asignar el equipo.',
        ], [
            'code' => 'codigo',
            'name' => 'nombre del equipo',
            'type' => 'tipo',
            'assigned_user_id' => 'usuario asignado',
            'status' => 'estado',
        ]);

        $exists = Equipment::where('company_id', $request->user()->company_id)
            ->where('code', $data['code'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['code' => 'Ese codigo ya existe en el inventario.'])->withInput();
        }

        $assignedUser = $this->assignedUserFor($request, $data['assigned_user_id'] ?? null);

        $equipment = Equipment::create([
            ...$data,
            'company_id' => $request->user()->company_id,
            'assigned_to' => $assignedUser?->name,
        ]);

        $this->audit($request, 'equipment_created', $equipment, ['code' => $equipment->code]);

        return back()->with('status', 'Equipo agregado al inventario.');
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->authorizeEquipment($request, $equipment);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:120', Rule::exists('company_areas', 'name')->where('company_id', $request->user()->company_id)],
            'assigned_user_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $request->user()->company_id)->where('role', 'usuario')],
            'status' => ['required', 'in:activo,mantenimiento,baja'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'assigned_user_id.exists' => 'Selecciona un usuario activo de esta empresa para asignar el equipo.',
        ], [
            'code' => 'codigo',
            'name' => 'nombre del equipo',
            'type' => 'tipo',
            'assigned_user_id' => 'usuario asignado',
            'status' => 'estado',
        ]);

        $exists = Equipment::where('company_id', $request->user()->company_id)
            ->where('code', $data['code'])
            ->whereKeyNot($equipment->id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['code' => 'Ese codigo ya existe en el inventario.'])->withInput();
        }

        $assignedUser = $this->assignedUserFor($request, $data['assigned_user_id'] ?? null);
        $equipment->update([
            ...$data,
            'assigned_to' => $assignedUser?->name,
        ]);
        $this->audit($request, 'equipment_updated', $equipment, ['code' => $equipment->code]);

        return back()->with('status', 'Equipo actualizado.');
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
        ], [
            'csv.required' => 'Selecciona un archivo CSV para importar inventario.',
            'csv.mimes' => 'El archivo debe ser CSV o TXT con columnas separadas por coma.',
        ]);

        $handle = fopen($data['csv']->getRealPath(), 'r');
        if (! $handle) {
            return back()->withErrors(['csv' => 'No se pudo leer el archivo CSV.']);
        }

        $headers = fgetcsv($handle) ?: [];
        $normalizedHeaders = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
        $hasHeaders = in_array('code', $normalizedHeaders, true) || in_array('codigo', $normalizedHeaders, true);
        $created = 0;
        $updated = 0;
        $rowNumber = 1;

        if (! $hasHeaders) {
            rewind($handle);
            $normalizedHeaders = ['code', 'name', 'type', 'area', 'assigned_to', 'status', 'notes'];
        }

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $item = $this->mapCsvRow($normalizedHeaders, $row);
            $code = $this->cleanCsvValue($item['code'] ?? $item['codigo'] ?? '');
            $name = $this->cleanCsvValue($item['name'] ?? $item['nombre'] ?? '');

            if ($code === '' || $name === '') {
                continue;
            }

            $area = $this->cleanCsvValue($item['area'] ?? '');
            if ($area !== '') {
                CompanyArea::firstOrCreate([
                    'company_id' => $request->user()->company_id,
                    'name' => $area,
                ]);
            }

            $payload = [
                'name' => $name,
                'type' => $this->cleanCsvValue($item['type'] ?? $item['tipo'] ?? 'Computadora') ?: 'Computadora',
                'area' => $area ?: null,
                'assigned_to' => $this->cleanCsvValue($item['assigned_to'] ?? $item['asignado'] ?? '') ?: null,
                'assigned_user_id' => null,
                'status' => in_array($this->cleanCsvValue($item['status'] ?? $item['estado'] ?? 'activo'), ['activo', 'mantenimiento', 'baja'], true)
                    ? $this->cleanCsvValue($item['status'] ?? $item['estado'] ?? 'activo')
                    : 'activo',
                'notes' => $this->cleanCsvValue($item['notes'] ?? $item['notas'] ?? '') ?: null,
            ];

            $assignedUser = $this->matchedAssignedUser($request, $payload['assigned_to']);
            if ($assignedUser) {
                $payload['assigned_user_id'] = $assignedUser->id;
                $payload['assigned_to'] = $assignedUser->name;
            }

            $equipment = Equipment::updateOrCreate(
                ['company_id' => $request->user()->company_id, 'code' => $code],
                $payload
            );

            $equipment->wasRecentlyCreated ? $created++ : $updated++;
        }

        fclose($handle);

        return back()->with('status', "Importacion finalizada. Creados: {$created}. Actualizados: {$updated}.");
    }

    public function report(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_unless($request->user()->isTechnician(), 403);
        $this->authorizeEquipment($request, $equipment);

        $ticket = DB::transaction(function () use ($equipment, $request): Ticket {
            $ticket = Ticket::create([
                'company_id' => $request->user()->company_id,
                'requester_id' => $request->user()->id,
                'assignee_id' => $request->user()->id,
                'equipment_id' => $equipment->id,
                'code' => $this->nextTicketCode($request->user()->company_id),
                'subject' => 'Reporte de equipo '.$equipment->code,
                'description' => 'Reporte tecnico generado desde inventario para revisar el equipo '.$equipment->name.'.',
                'category' => 'Inventario',
                'area' => $equipment->area ?? $request->user()->area ?? 'Soporte',
                'phone' => 'No aplica',
                'request_type' => 'mantenimiento',
                'priority' => 'media',
                'status' => 'asignado',
                'sla_due_at' => now()->addHours(48),
            ]);

            $ticket->comments()->create([
                'user_id' => $request->user()->id,
                'body' => 'Equipo reportado desde el inventario tecnico.',
            ]);

            return $ticket;
        });

        $this->audit($request, 'equipment_reported', $equipment, ['ticket_id' => $ticket->id]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Reporte de equipo creado.');
    }

    private function authorizeEquipment(Request $request, Equipment $equipment): void
    {
        abort_unless($equipment->company_id === $request->user()->company_id, 404);
    }

    private function assignedUserFor(Request $request, mixed $userId): ?User
    {
        if (empty($userId)) {
            return null;
        }

        return User::where('company_id', $request->user()->company_id)
            ->where('role', 'usuario')
            ->where('is_active', true)
            ->findOrFail((int) $userId);
    }

    private function matchedAssignedUser(Request $request, ?string $assignedTo): ?User
    {
        $assignedTo = trim((string) $assignedTo);

        if ($assignedTo === '') {
            return null;
        }

        return User::where('company_id', $request->user()->company_id)
            ->where('role', 'usuario')
            ->where('is_active', true)
            ->where(function ($query) use ($assignedTo): void {
                $query->where('name', $assignedTo)->orWhere('email', $assignedTo);
            })
            ->first();
    }

    private function mapCsvRow(array $headers, array $row): array
    {
        $mapped = [];

        foreach ($headers as $index => $header) {
            $mapped[$header] = $row[$index] ?? null;
        }

        return $mapped;
    }

    private function cleanCsvValue(?string $value): string
    {
        return trim(strip_tags((string) $value));
    }

    private function nextTicketCode(int $companyId): string
    {
        $next = Ticket::where('company_id', $companyId)->count() + 1;

        do {
            $code = 'TK-'.$companyId.'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (Ticket::where('code', $code)->exists());

        return $code;
    }
}
