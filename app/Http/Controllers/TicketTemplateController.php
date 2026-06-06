<?php

namespace App\Http\Controllers;

use App\Models\TicketTemplate;
use App\Models\TicketTemplateField;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TicketTemplateController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        TicketTemplate::ensureDefaults($request->user()->company_id);

        return view('templates.index', [
            'templates' => TicketTemplate::with('fields')
                ->where('company_id', $request->user()->company_id)
                ->orderBy('request_type')
                ->get(),
        ]);
    }

    public function update(Request $request, TicketTemplate $template): RedirectResponse
    {
        $this->authorizeTemplate($request, $template);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:800'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Plantilla actualizada.');
    }

    public function storeField(Request $request, TicketTemplate $template): RedirectResponse
    {
        $this->authorizeTemplate($request, $template);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:text,textarea,select,number,date'],
            'options' => ['nullable', 'string', 'max:1000'],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $template->fields()->create([
            'label' => $data['label'],
            'name' => $this->uniqueFieldName($template, $data['label']),
            'type' => $data['type'],
            'options' => $this->parseOptions($data['options'] ?? null),
            'is_required' => $request->boolean('is_required'),
            'sort_order' => $data['sort_order'] ?? (($template->fields()->count() + 1) * 10),
        ]);

        return back()->with('status', 'Campo agregado a la plantilla.');
    }

    public function updateField(Request $request, TicketTemplateField $field): RedirectResponse
    {
        $this->authorizeTemplate($request, $field->template);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:text,textarea,select,number,date'],
            'options' => ['nullable', 'string', 'max:1000'],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $field->update([
            'label' => $data['label'],
            'type' => $data['type'],
            'options' => $this->parseOptions($data['options'] ?? null),
            'is_required' => $request->boolean('is_required'),
            'sort_order' => $data['sort_order'] ?? $field->sort_order,
        ]);

        return back()->with('status', 'Campo actualizado.');
    }

    public function destroyField(Request $request, TicketTemplateField $field): RedirectResponse
    {
        $this->authorizeTemplate($request, $field->template);

        $field->delete();

        return back()->with('status', 'Campo eliminado.');
    }

    private function authorizeTemplate(Request $request, TicketTemplate $template): void
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($template->company_id === $request->user()->company_id, 404);
    }

    private function parseOptions(?string $options): ?array
    {
        $items = collect(preg_split('/\r\n|\r|\n/', (string) $options))
            ->map(fn ($item) => trim(strip_tags($item)))
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : $items;
    }

    private function uniqueFieldName(TicketTemplate $template, string $label): string
    {
        $base = Str::slug($label, '_') ?: 'campo';
        $name = $base;
        $count = 2;

        while ($template->fields()->where('name', $name)->exists()) {
            $name = $base.'_'.$count;
            $count++;
        }

        return $name;
    }
}
