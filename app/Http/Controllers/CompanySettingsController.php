<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CompanySettingsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('company.settings', [
            'company' => $request->user()->company,
            'staff' => User::where('company_id', $request->user()->company_id)
                ->whereIn('role', ['admin', 'tecnico'])
                ->orderBy('role')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $companyText = 'regex:/^[\pL\pN\s.,&()#\'-]+$/u';

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:160', $companyText],
            'legal_name' => ['required', 'string', 'max:180', $companyText],
            'trade_name' => ['required', 'string', 'max:160', $companyText],
            'company_type' => ['required', 'in:individual,sociedad,corporacion,ong,gobierno,otro'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'default_theme_mode' => ['required', 'in:dark,light'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $company = $request->user()->company;
        $payload = [
            'name' => $this->cleanText($data['company_name']),
            'legal_name' => $this->cleanText($data['legal_name']),
            'trade_name' => $this->cleanText($data['trade_name']),
            'company_type' => $data['company_type'],
            'color_palette' => 'custom',
            'primary_color' => $data['primary_color'],
            'secondary_color' => $data['secondary_color'],
            'default_theme_mode' => $data['default_theme_mode'],
        ];

        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            $fileName = Str::slug($data['trade_name']).'-'.Str::random(8).'.'.$logo->extension();
            if (! is_dir(public_path('uploads/company-logos'))) {
                mkdir(public_path('uploads/company-logos'), 0755, true);
            }
            $logo->move(public_path('uploads/company-logos'), $fileName);
            $payload['logo_path'] = 'uploads/company-logos/'.$fileName;
        }

        $company->update($payload);

        AuditLog::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'action' => 'company_settings_updated',
            'subject_type' => Company::class,
            'subject_id' => $company->id,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'Configuracion de empresa actualizada.');
    }

    private function cleanText(string $value): string
    {
        return trim(strip_tags($value));
    }
}
