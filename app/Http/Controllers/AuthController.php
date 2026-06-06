<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showPortal(): View
    {
        return view('auth.login');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showAdminLogin(): View
    {
        return view('auth.login');
    }

    public function showUserLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Las credenciales no coinciden o el usuario esta inactivo.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        AuditLog::create([
            'company_id' => $request->user()->company_id,
            'user_id' => $request->user()->id,
            'action' => 'login',
            'ip_address' => $request->ip(),
        ]);

        if ($request->user()->isUser()) {
            return redirect()->intended(route('dashboard'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request): RedirectResponse
    {
        $companyText = 'regex:/^[\pL\pN\s.,&()#\'-]+$/u';
        $personName = 'regex:/^[\pL\s.\'-]+$/u';

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:160', $companyText],
            'legal_name' => ['required', 'string', 'max:180', $companyText],
            'trade_name' => ['required', 'string', 'max:160', $companyText],
            'company_type' => ['required', 'in:individual,sociedad,corporacion,ong,gobierno,otro'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'admin_name' => ['required', 'string', 'max:120', $personName],
            'admin_email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'admin_password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
            'technicians' => ['nullable', 'array'],
            'technicians.*.name' => ['nullable', 'required_with:technicians.*.email,technicians.*.password', 'string', 'max:120', $personName],
            'technicians.*.email' => ['nullable', 'required_with:technicians.*.name,technicians.*.password', 'email:rfc', 'max:160', 'unique:users,email'],
            'technicians.*.password' => ['nullable', 'required_with:technicians.*.name,technicians.*.email', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            $fileName = Str::slug($data['trade_name']).'-'.Str::random(8).'.'.$logo->extension();
            if (! is_dir(public_path('uploads/company-logos'))) {
                mkdir(public_path('uploads/company-logos'), 0755, true);
            }
            $logo->move(public_path('uploads/company-logos'), $fileName);
            $logoPath = 'uploads/company-logos/'.$fileName;
        }

        $company = Company::create([
            'name' => $this->cleanText($data['company_name']),
            'legal_name' => $this->cleanText($data['legal_name']),
            'trade_name' => $this->cleanText($data['trade_name']),
            'company_type' => $data['company_type'],
            'slug' => Str::slug($data['company_name']).'-'.Str::lower(Str::random(5)),
            'contact_email' => Str::lower($data['admin_email']),
            'color_palette' => 'custom',
            'primary_color' => $data['primary_color'],
            'secondary_color' => $data['secondary_color'],
            'logo_path' => $logoPath,
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'name' => $this->cleanText($data['admin_name']),
            'email' => Str::lower($data['admin_email']),
            'password' => $data['admin_password'],
            'role' => 'admin',
        ]);

        foreach ($data['technicians'] ?? [] as $technician) {
            if (empty($technician['email'])) {
                continue;
            }

            User::create([
                'company_id' => $company->id,
                'created_by_id' => $user->id,
                'name' => $this->cleanText($technician['name']),
                'email' => Str::lower($technician['email']),
                'password' => $technician['password'],
                'role' => 'tecnico',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'action' => 'company_registered',
            'subject_type' => Company::class,
            'subject_id' => $company->id,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('dashboard')->with('status', 'Empresa creada. Ya puedes registrar tickets y usuarios.');
    }

    private function cleanText(string $value): string
    {
        return trim(strip_tags($value));
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->user()) {
            AuditLog::create([
                'company_id' => $request->user()->company_id,
                'user_id' => $request->user()->id,
                'action' => 'logout',
                'ip_address' => $request->ip(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal');
    }
}
