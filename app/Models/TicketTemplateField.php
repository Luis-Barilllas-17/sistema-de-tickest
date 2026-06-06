<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ticket_template_id', 'label', 'name', 'type', 'options', 'is_required', 'sort_order'])]
class TicketTemplateField extends Model
{
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TicketTemplate::class, 'ticket_template_id');
    }
}
