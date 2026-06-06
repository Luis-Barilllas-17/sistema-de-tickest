<?php

namespace App\Http\Controllers;

use App\Models\CompanyArea;
use App\Models\Equipment;
use App\Models\SavedFilter;
use App\Models\Ticket;
use App\Models\TicketLink;
use App\Models\TicketTemplate;
use App\Models\User;
use App\Support\AuditsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketController extends Controller
{
    use AuditsActivity;

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($request->filled('saved_filter')) {
            $savedFilter = SavedFilter::where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->where('context', 'tickets')
                ->findOrFail($request->integer('saved_filter'));

            return redirect()->route('tickets.index', $savedFilter->filters);
        }

        $query = Ticket::with(['requester', 'assignee', 'equipment'])
            ->where('company_id', $user->company_id)
            ->latest();

        if ($user->isUser()) {
            $query->where('requester_id', $user->id);
        }

        if ($user->isTechnician()) {
            if ($request->string('scope')->toString() === 'unassigned') {
                $query->whereNull('assignee_id')
                    ->where('status', 'abierto');
            } elseif ($request->string('scope')->toString() === 'mine') {
                $query->where('assignee_id', $user->id);
            } else {
                $query->where(function ($nested) use ($user): void {
                    $nested->where('assignee_id', $user->id)
                        ->orWhere('requester_id', $user->id);
                });
            }
        }

        if ($request->string('scope')->toString() === 'mine' && ! $user->isTechnician()) {
            $query->where('assignee_id', $user->id);
        }

        $queueTickets = (clone $query)->get();

        foreach (['status', 'priority', 'category', 'area'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->string($filter));
            }
        }

        if ($request->filled('q')) {
            $query->where(function ($nested) use ($request): void {
                $nested->where('code', 'like', '%'.$request->q.'%')
                    ->orWhere('subject', 'like', '%'.$request->q.'%');
            });
        }

        return view('tickets.index', [
            'tickets' => $query->paginate(12)->withQueryString(),
            'areas' => $this->areasFor($request),
            'savedFilters' => SavedFilter::where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->where('context', 'tickets')
                ->orderBy('name')
                ->get(),
            'queueMetrics' => [
                'total' => $queueTickets->count(),
                'pendientes' => $queueTickets->where('status', 'pendiente_aprobacion')->count(),
                'asignados' => $queueTickets->whereIn('status', ['asignado', 'en_proceso', 'en_espera', 'escalado'])->count(),
                'vencidos' => $queueTickets->filter->is_overdue->count(),
                'resueltos' => $queueTickets->whereIn('status', ['resuelto', 'cerrado'])->count(),
            ],
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->user()->isUser() && ! $request->user()->isTechnician()) {
            return redirect()->route('tickets.index');
        }

        TicketTemplate::ensureDefaults($request->user()->company_id);

        return view('tickets.create', [
            'equipment' => $this->equipmentFor($request),
            'areas' => $this->areasFor($request),
            'templates' => TicketTemplate::with('fields')
                ->where('company_id', $request->user()->company_id)
                ->where('is_active', true)
                ->get()
                ->keyBy('request_type'),
        ]);
    }

    public function userTickets(Request $request): View
    {
        abort_unless($request->user()->isUser(), 403);

        return view('tickets.user-index', [
            'tickets' => Ticket::with(['assignee', 'equipment'])
                ->where('company_id', $request->user()->company_id)
                ->where('requester_id', $request->user()->id)
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isUser() || $user->isTechnician(), 403);

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'equipment_id' => ['nullable', 'exists:equipment,id'],
            'area' => ['required', 'string', 'max:120', Rule::exists('company_areas', 'name')->where('company_id', $user->company_id)],
            'phone' => ['required', 'string', 'max:30'],
            'request_type' => ['required', 'in:incidente,requerimiento,acceso,mantenimiento,consulta,cambio'],
            'priority' => ['required', 'in:baja,media,alta,critica'],
            'description' => ['required', 'string', 'min:5'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ], $this->validationMessages(), $this->validationAttributes());

        if (empty($data['equipment_id'])) {
            $data['equipment_id'] = null;
        }

        if (! empty($data['equipment_id'])) {
            $this->ensureEquipmentSameCompany($request, (int) $data['equipment_id']);
        }

        TicketTemplate::ensureDefaults($user->company_id);
        $template = TicketTemplate::with('fields')
            ->where('company_id', $user->company_id)
            ->where('request_type', $data['request_type'])
            ->where('is_active', true)
            ->first();
        $dynamicValues = $this->validateTemplateValues($request, $template);

        $ticket = DB::transaction(function () use ($data, $request, $user, $template, $dynamicValues) {
            $type = $data['request_type'];
            unset($data['attachments']);

            $ticket = Ticket::create([
                ...$data,
                'company_id' => $user->company_id,
                'requester_id' => $user->id,
                'assignee_id' => null,
                'template_id' => $template?->id,
                'code' => $this->nextCode($user->company_id),
                'category' => $this->categoryFromType($type),
                'status' => 'pendiente_aprobacion',
                'sla_due_at' => $this->slaDueAt($data['priority']),
            ]);

            $ticket->comments()->create([
                'user_id' => $user->id,
                'body' => 'Ticket creado y pendiente de aprobacion del administrador.',
            ]);

            $this->storeAttachments($request, $ticket);
            $this->storeDynamicValues($ticket, $dynamicValues);

            return $ticket;
        });

        $this->audit($request, 'ticket_created', $ticket, ['priority' => $ticket->priority]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket creado y enviado para aprobacion.');
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorizeTenant($request, $ticket);

        return view('tickets.show', [
            'ticket' => $ticket->load(['requester', 'assignee', 'equipment', 'comments.user', 'attachments.user', 'dynamicValues.field', 'survey.user']),
            'agents' => $this->agentsFor($request),
            'linkableTickets' => $request->user()->isUser()
                ? collect()
                : Ticket::where('company_id', $request->user()->company_id)
                    ->whereKeyNot($ticket->id)
                    ->latest()
                    ->take(80)
                    ->get(['id', 'code', 'subject', 'status']),
            'ticketLinks' => $this->linksFor($ticket),
        ]);
    }

    public function edit(Request $request, Ticket $ticket): View
    {
        $this->authorizeTenant($request, $ticket, adminOnly: true);
        abort_if($request->user()->isTechnician() && $ticket->assignee_id !== $request->user()->id, 403);

        return view('tickets.edit', [
            'ticket' => $ticket,
            'agents' => $this->agentsFor($request),
            'equipment' => $this->equipmentFor($request),
            'areas' => $this->areasFor($request),
        ]);
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTenant($request, $ticket, adminOnly: true);
        abort_if($request->user()->isTechnician() && $ticket->assignee_id !== $request->user()->id, 403);

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:5'],
            'category' => ['required', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:120', Rule::exists('company_areas', 'name')->where('company_id', $request->user()->company_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'request_type' => ['required', 'in:incidente,requerimiento,acceso,mantenimiento,consulta,cambio'],
            'equipment_id' => ['nullable', 'exists:equipment,id'],
            'priority' => ['required', 'in:baja,media,alta,critica'],
            'status' => ['required', 'in:pendiente_aprobacion,abierto,asignado,en_proceso,en_espera,escalado,resuelto,cerrado,rechazado'],
            'assignee_id' => ['nullable', 'exists:users,id'],
        ], $this->validationMessages(), $this->validationAttributes());

        if (! empty($data['assignee_id'])) {
            $this->ensureSameCompany($request, (int) $data['assignee_id']);
        }
        if ($request->user()->isTechnician() && $ticket->assignee_id === null) {
            abort_unless((int) ($data['assignee_id'] ?? 0) === $request->user()->id, 403);
        }
        if (! empty($data['equipment_id'])) {
            $this->ensureEquipmentSameCompany($request, (int) $data['equipment_id']);
        }
        if (in_array($data['status'], ['pendiente_aprobacion', 'cerrado', 'rechazado'], true)) {
            abort_unless($request->user()->isAdmin(), 403);
        }
        $data['closed_at'] = in_array($data['status'], ['cerrado', 'rechazado'], true) ? now() : null;
        $ticket->update($data);
        $this->audit($request, 'ticket_updated', $ticket, ['status' => $ticket->status]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket actualizado.');
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTenant($request, $ticket, adminOnly: true);
        abort_if($request->user()->isTechnician() && $ticket->assignee_id !== $request->user()->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:pendiente_aprobacion,abierto,asignado,en_proceso,en_espera,escalado,resuelto,cerrado,rechazado'],
        ]);

        if (in_array($data['status'], ['pendiente_aprobacion', 'cerrado', 'rechazado'], true)) {
            abort_unless($request->user()->isAdmin(), 403);
        }

        $ticket->update([
            'status' => $data['status'],
            'closed_at' => in_array($data['status'], ['cerrado', 'rechazado'], true) ? now() : null,
        ]);

        if ($data['status'] === 'resuelto') {
            $ticket->comments()->create([
                'user_id' => $request->user()->id,
                'body' => 'Solucion marcada como resuelta. Queda pendiente la validacion del usuario.',
            ]);
        }

        $this->audit($request, 'ticket_status_changed', $ticket, ['status' => $ticket->status]);

        return back()->with('status', 'Estado actualizado.');
    }

    public function approve(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTenant($request, $ticket, adminOnly: true);
        abort_unless($request->user()->isAdmin(), 403);

        $ticket->update([
            'status' => $ticket->assignee_id ? 'asignado' : 'abierto',
            'closed_at' => null,
        ]);

        $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body' => 'Ticket aprobado por administracion.',
        ]);

        $this->audit($request, 'ticket_approved', $ticket);

        return back()->with('status', 'Ticket aprobado.');
    }

    public function reject(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTenant($request, $ticket, adminOnly: true);
        abort_if($request->user()->isTechnician() && $ticket->assignee_id !== $request->user()->id, 403);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], $this->validationMessages(), ['reason' => 'motivo']);

        $ticket->update([
            'status' => 'rechazado',
            'closed_at' => now(),
        ]);

        $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body' => 'Ticket rechazado / no realizado. Motivo: '.$data['reason'],
        ]);

        $this->audit($request, 'ticket_rejected', $ticket);

        return back()->with('status', 'Ticket rechazado.');
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTenant($request, $ticket, adminOnly: true);

        $data = $request->validate([
            'assignee_id' => ['nullable', 'exists:users,id'],
            'sla_hours' => ['nullable', 'integer', 'in:4,8,12,24,48,72,96'],
        ], $this->validationMessages(), $this->validationAttributes());

        if (! empty($data['assignee_id'])) {
            $this->ensureSameCompany($request, (int) $data['assignee_id']);
        }

        $updates = [
            'assignee_id' => $data['assignee_id'] ?? null,
            'status' => $this->statusAfterAssignment($ticket->status, ! empty($data['assignee_id'])),
        ];

        if (! empty($data['sla_hours'])) {
            $updates['sla_due_at'] = now()->addHours((int) $data['sla_hours']);
        }

        $ticket->update($updates);

        $this->audit($request, 'ticket_assigned', $ticket, ['assignee_id' => $ticket->assignee_id]);

        return back()->with('status', 'Responsable actualizado.');
    }

    private function authorizeTenant(Request $request, Ticket $ticket, bool $adminOnly = false): void
    {
        abort_unless($ticket->company_id === $request->user()->company_id, 404);
        abort_if($adminOnly && $request->user()->isUser(), 403);
        abort_if($request->user()->isUser() && $ticket->requester_id !== $request->user()->id, 403);
        abort_if(
            $request->user()->isTechnician()
            && $ticket->assignee_id !== $request->user()->id
            && $ticket->requester_id !== $request->user()->id
            && ! ($ticket->assignee_id === null && $ticket->status === 'abierto'),
            403
        );
    }

    private function ensureSameCompany(Request $request, int $userId): void
    {
        abort_unless(
            User::where('company_id', $request->user()->company_id)
                ->where('role', 'tecnico')
                ->whereKey($userId)
                ->exists(),
            422
        );
    }

    private function ensureEquipmentSameCompany(Request $request, int $equipmentId): void
    {
        $query = Equipment::where('company_id', $request->user()->company_id)
            ->where('status', '!=', 'baja')
            ->whereKey($equipmentId);

        if ($request->user()->isUser()) {
            $query->where(function ($nested) use ($request): void {
                $nested->where('assigned_user_id', $request->user()->id)
                    ->orWhere(function ($legacy) use ($request): void {
                        $legacy->whereNull('assigned_user_id')
                            ->where('assigned_to', $request->user()->name);
                    });
            });
        }

        abort_unless($query->exists(), 422);
    }

    private function ensureAreaSameCompany(Request $request, string $area): void
    {
        abort_unless(
            CompanyArea::where('company_id', $request->user()->company_id)->where('name', $area)->exists(),
            422
        );
    }

    private function statusAfterAssignment(string $currentStatus, bool $hasAssignee): string
    {
        if (in_array($currentStatus, ['pendiente_aprobacion', 'rechazado'], true)) {
            return $currentStatus;
        }

        if (! $hasAssignee && $currentStatus === 'asignado') {
            return 'abierto';
        }

        return $hasAssignee ? 'asignado' : $currentStatus;
    }

    private function agentsFor(Request $request)
    {
        return User::where('company_id', $request->user()->company_id)
            ->where('role', 'tecnico')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function equipmentFor(Request $request)
    {
        $query = Equipment::where('company_id', $request->user()->company_id)
            ->where('status', '!=', 'baja')
            ->with('assignedUser');

        if ($request->user()->isUser()) {
            $query->where(function ($nested) use ($request): void {
                $nested->where('assigned_user_id', $request->user()->id)
                    ->orWhere(function ($legacy) use ($request): void {
                        $legacy->whereNull('assigned_user_id')
                            ->where('assigned_to', $request->user()->name);
                    });
            });
        }

        return $query->orderBy('code')->get();
    }

    private function areasFor(Request $request)
    {
        return CompanyArea::where('company_id', $request->user()->company_id)
            ->orderBy('name')
            ->get();
    }

    private function nextCode(int $companyId): string
    {
        return 'TK-'.$companyId.'-'.str_pad((string) (Ticket::where('company_id', $companyId)->count() + 1), 5, '0', STR_PAD_LEFT);
    }

    private function storeAttachments(Request $request, Ticket $ticket): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }

        $directory = 'uploads/ticket-attachments/'.$ticket->company_id.'/'.$ticket->id;
        File::ensureDirectoryExists(public_path($directory));

        foreach ($request->file('attachments', []) as $file) {
            if (! $file->isValid()) {
                continue;
            }

            $fileName = Str::uuid().'.'.$file->extension();
            $file->move(public_path($directory), $fileName);

            $ticket->attachments()->create([
                'user_id' => $request->user()->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $directory.'/'.$fileName,
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize() ?: 0,
            ]);
        }
    }

    private function validateTemplateValues(Request $request, ?TicketTemplate $template): array
    {
        if (! $template) {
            return [];
        }

        $values = [];
        $errors = [];
        $input = $request->input('template_fields', []);

        foreach ($template->fields as $field) {
            $value = trim(strip_tags((string) ($input[$field->id] ?? '')));

            if ($field->is_required && $value === '') {
                $errors['template_fields.'.$field->id] = 'El campo '.$field->label.' es obligatorio.';
                continue;
            }

            if ($value === '') {
                continue;
            }

            if (mb_strlen($value) > 1000) {
                $errors['template_fields.'.$field->id] = 'El campo '.$field->label.' no debe superar 1000 caracteres.';
                continue;
            }

            if ($field->type === 'select' && ! in_array($value, $field->options ?? [], true)) {
                $errors['template_fields.'.$field->id] = 'El valor seleccionado para '.$field->label.' no es valido.';
                continue;
            }

            if ($field->type === 'number' && ! is_numeric($value)) {
                $errors['template_fields.'.$field->id] = 'El campo '.$field->label.' debe ser numerico.';
                continue;
            }

            if ($field->type === 'date' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $errors['template_fields.'.$field->id] = 'El campo '.$field->label.' debe ser una fecha valida.';
                continue;
            }

            $values[] = [
                'ticket_template_field_id' => $field->id,
                'value' => $value,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }

    private function storeDynamicValues(Ticket $ticket, array $values): void
    {
        foreach ($values as $value) {
            $ticket->dynamicValues()->create($value);
        }
    }

    private function linksFor(Ticket $ticket)
    {
        $direct = TicketLink::with(['relatedTicket', 'creator'])
            ->where('company_id', $ticket->company_id)
            ->where('ticket_id', $ticket->id)
            ->get()
            ->map(fn (TicketLink $link) => [
                'id' => $link->id,
                'type' => $link->type,
                'notes' => $link->notes,
                'ticket' => $link->relatedTicket,
                'direction' => 'directa',
            ]);

        $inverse = TicketLink::with(['ticket', 'creator'])
            ->where('company_id', $ticket->company_id)
            ->where('related_ticket_id', $ticket->id)
            ->get()
            ->map(fn (TicketLink $link) => [
                'id' => $link->id,
                'type' => $link->type,
                'notes' => $link->notes,
                'ticket' => $link->ticket,
                'direction' => 'inversa',
            ]);

        return $direct->merge($inverse);
    }

    private function slaDueAt(string $priority): Carbon
    {
        return now()->addHours(match ($priority) {
            'critica' => 4,
            'alta' => 12,
            'media' => 48,
            default => 96,
        });
    }

    private function priorityFromType(string $type): string
    {
        return match ($type) {
            'incidente', 'acceso' => 'alta',
            'mantenimiento', 'cambio' => 'media',
            default => 'baja',
        };
    }

    private function categoryFromType(string $type): string
    {
        return match ($type) {
            'incidente' => 'Incidente',
            'requerimiento' => 'Requerimiento',
            'acceso' => 'Acceso',
            'mantenimiento' => 'Mantenimiento',
            'consulta' => 'Consulta',
            'cambio' => 'Cambio',
            default => 'Soporte general',
        };
    }

    private function subjectFromType(string $type): string
    {
        return 'Solicitud de '.$this->categoryFromType($type);
    }

    private function validationMessages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max' => 'El campo :attribute no debe superar :max caracteres.',
            'min' => 'El campo :attribute debe tener al menos :min caracteres.',
            'in' => 'El valor seleccionado para :attribute no es valido.',
            'exists' => 'El responsable seleccionado no existe.',
            'area.exists' => 'El area seleccionada no existe para tu empresa.',
            'equipment_id.exists' => 'El equipo seleccionado no existe en el inventario de tu empresa.',
            'assignee_id.exists' => 'El responsable seleccionado no pertenece a tu empresa.',
            'attachments.array' => 'Las evidencias deben enviarse como una lista de imagenes.',
            'attachments.max' => 'Solo puedes adjuntar hasta 5 imagenes por ticket.',
            'attachments.*.image' => 'Cada evidencia debe ser una imagen valida.',
            'attachments.*.mimes' => 'Las evidencias solo pueden ser JPG, PNG, WEBP o GIF.',
            'attachments.*.max' => 'Cada imagen no debe superar 4 MB.',
        ];
    }

    private function validationAttributes(): array
    {
        return [
            'subject' => 'asunto',
            'description' => 'descripcion',
            'category' => 'categoria',
            'area' => 'area',
            'phone' => 'telefono',
            'request_type' => 'tipo de solicitud',
            'equipment_id' => 'equipo',
            'priority' => 'prioridad',
            'assignee_id' => 'responsable',
            'sla_hours' => 'tiempo de espera',
            'status' => 'estado',
            'attachments' => 'evidencias',
            'attachments.*' => 'imagen',
        ];
    }
}
