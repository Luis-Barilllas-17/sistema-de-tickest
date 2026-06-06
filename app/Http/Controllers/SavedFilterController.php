<?php

namespace App\Http\Controllers;

use App\Models\SavedFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedFilterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'context' => ['required', 'in:tickets'],
            'filters' => ['nullable', 'array'],
        ], [
            'name.required' => 'Escribe un nombre para guardar este filtro.',
        ]);

        $allowed = ['q', 'scope', 'status', 'area', 'priority'];
        $filters = collect($data['filters'] ?? [])
            ->only($allowed)
            ->filter(fn ($value) => filled($value))
            ->all();

        SavedFilter::updateOrCreate(
            [
                'company_id' => $request->user()->company_id,
                'user_id' => $request->user()->id,
                'context' => $data['context'],
                'name' => $data['name'],
            ],
            ['filters' => $filters]
        );

        return back()->with('status', 'Filtro guardado para tu usuario.');
    }

    public function destroy(Request $request, SavedFilter $savedFilter): RedirectResponse
    {
        abort_unless($savedFilter->company_id === $request->user()->company_id && $savedFilter->user_id === $request->user()->id, 404);

        $savedFilter->delete();

        return back()->with('status', 'Filtro eliminado.');
    }
}
