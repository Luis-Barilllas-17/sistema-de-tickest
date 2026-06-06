<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

trait AuditsActivity
{
    protected function audit(Request $request, string $action, ?Model $subject = null, array $metadata = []): void
    {
        $user = $request->user();

        AuditLog::create([
            'company_id' => $user instanceof User ? $user->company_id : null,
            'user_id' => $user instanceof User ? $user->id : null,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
        ]);
    }
}
