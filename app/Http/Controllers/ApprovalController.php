<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('approvals.index', [
            'tickets' => Ticket::with(['requester', 'equipment', 'dynamicValues.field'])
                ->where('company_id', $request->user()->company_id)
                ->where('status', 'pendiente_aprobacion')
                ->latest()
                ->paginate(12),
        ]);
    }
}
