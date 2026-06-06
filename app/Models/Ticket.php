<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'requester_id',
    'assignee_id',
    'equipment_id',
    'template_id',
    'code',
    'subject',
    'description',
    'category',
    'area',
    'phone',
    'request_type',
    'priority',
    'status',
    'sla_due_at',
    'closed_at',
    'solution_validated_at',
    'solution_validated_by',
])]
class Ticket extends Model
{
    protected function casts(): array
    {
        return [
            'sla_due_at' => 'datetime',
            'closed_at' => 'datetime',
            'solution_validated_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TicketTemplate::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function dynamicValues(): HasMany
    {
        return $this->hasMany(TicketDynamicValue::class);
    }

    public function survey()
    {
        return $this->hasOne(TicketSurvey::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(TicketLink::class);
    }

    public function inverseLinks(): HasMany
    {
        return $this->hasMany(TicketLink::class, 'related_ticket_id');
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->sla_due_at && ! in_array($this->status, ['resuelto', 'cerrado', 'rechazado'], true) && $this->sla_due_at->isPast();
    }
}
