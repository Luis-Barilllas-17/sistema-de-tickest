<?php

namespace App\Http\Controllers;

use App\Models\CompanyArea;
use App\Models\User;
use App\Support\AuditsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    use AuditsActivity;

    public function index(Request $request): View
    {
        abort_unless($request->user()->canManageUsers(), 403);

        $query = User::where('company_id', $request->user()->company_id)
            ->withCount([
                'tickets',
                'assignedTickets',
                'assignedTickets as assigned_open_count' => fn ($query) => $query->whereNotIn('status', ['resuelto', 'cerrado', 'rechazado']),
                'assignedTickets as assigned_resolved_count' => fn ($query) => $query->whereIn('status', ['resuelto', 'cerrado']),
            ]);

        if ($request->filled('role') && in_array($request->string('role')->toString(), ['usuario', 'tecnico', 'admin'], true)) {
            $query->where('role', $request->string('role')->toString());
        }

        if ($request->filled('status')) {
            $request->string('status')->toString() === 'activo'
                ? $query->where('is_active', true)
                : $query->where('is_active', false);
        }

        if ($request->filled('q')) {
            $query->where(function ($nested) use ($request): void {
                $nested->where('name', 'like', '%'.$request->q.'%')
                    ->orWhere('email', 'like', '%'.$request->q.'%')
                    ->orWhere('area', 'like', '%'.$request->q.'%');
            });
        }

        return view('users.index', [
            'users' => $query->orderBy('role')->orderBy('name')->paginate(12)->withQueryString(),
            'areas' => CompanyArea::where('company_id', $request->user()->company_id)
                ->orderBy('name')
                ->get(),
            'roleCounts' => User::where('company_id', $request->user()->company_id)
                ->selectRaw('role, count(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role'),
        ]);
    }

    public function technicians(Request $request): RedirectResponse
    {
        return redirect()->route('users.index', ['role' => 'tecnico']);
    }

    public function administrators(Request $request): RedirectResponse
    {
        return redirect()->route('users.index', ['role' => 'admin']);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canManageUsers(), 403);

        $roles = $request->user()->isAdmin() ? 'admin,tecnico,usuario' : 'usuario';
        $personName = 'regex:/^[\pL\s.\'-]+$/u';
        $areaRules = [$request->input('role') === 'usuario' ? 'required' : 'nullable', 'string', 'max:120',
            Rule::exists('company_areas', 'name')->where('company_id', $request->user()->company_id),
        ];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', $personName],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'role' => ['required', 'in:'.$roles],
            'area' => $areaRules,
            'theme_mode' => ['required', 'in:dark,light'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);

        $user = User::create([
            ...$data,
            'name' => $this->cleanText($data['name']),
            'email' => Str::lower($data['email']),
            'company_id' => $request->user()->company_id,
            'created_by_id' => $request->user()->id,
        ]);

        $this->audit($request, 'user_created', $user, ['role' => $user->role]);

        return back()->with('status', 'Usuario creado para la empresa.');
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $this->authorizeUserManagement($request, $usuario);

        $roles = $request->user()->isAdmin() ? 'admin,tecnico,usuario' : 'usuario';
        $personName = 'regex:/^[\pL\s.\'-]+$/u';
        $areaRules = [$request->input('role') === 'usuario' ? 'required' : 'nullable', 'string', 'max:120',
            Rule::exists('company_areas', 'name')->where('company_id', $request->user()->company_id),
        ];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', $personName],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email,'.$usuario->id],
            'role' => ['required', 'in:'.$roles],
            'area' => $areaRules,
            'theme_mode' => ['required', 'in:dark,light'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['name'] = $this->cleanText($data['name']);
        $data['email'] = Str::lower($data['email']);

        if ($request->user()->isTechnician()) {
            $data['role'] = 'usuario';
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $data['is_active'] = $request->boolean('is_active');
        $usuario->update($data);

        $this->audit($request, 'user_updated', $usuario, ['role' => $usuario->role]);

        return back()->with('status', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        $this->authorizeUserManagement($request, $usuario);
        abort_if($usuario->id === $request->user()->id, 422);

        $usuario->update(['is_active' => false]);
        $this->audit($request, 'user_disabled', $usuario);

        return back()->with('status', 'Usuario desactivado.');
    }

    private function authorizeUserManagement(Request $request, User $usuario): void
    {
        abort_unless($request->user()->canManageUsers(), 403);
        abort_unless($usuario->company_id === $request->user()->company_id, 404);

        if ($request->user()->isTechnician()) {
            abort_unless($usuario->created_by_id === $request->user()->id && $usuario->role === 'usuario', 403);
        }
    }

    private function cleanText(string $value): string
    {
        return trim(strip_tags($value));
    }

}
