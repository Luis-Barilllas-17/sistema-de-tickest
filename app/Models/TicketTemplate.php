<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['company_id', 'request_type', 'name', 'description', 'is_active'])]
class TicketTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(TicketTemplateField::class)->orderBy('sort_order')->orderBy('id');
    }

    public static function ensureDefaults(int $companyId): void
    {
        foreach (self::defaults() as $type => $definition) {
            $template = self::firstOrCreate(
                ['company_id' => $companyId, 'request_type' => $type],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'is_active' => true,
                ]
            );

            if ($template->fields()->exists()) {
                continue;
            }

            foreach ($definition['fields'] as $index => $field) {
                $template->fields()->create([
                    'label' => $field['label'],
                    'name' => Str::slug($field['label'], '_'),
                    'type' => $field['type'],
                    'options' => $field['options'] ?? null,
                    'is_required' => $field['required'] ?? false,
                    'sort_order' => ($index + 1) * 10,
                ]);
            }
        }
    }

    public static function defaults(): array
    {
        return [
            'incidente' => [
                'name' => 'Incidente tecnico',
                'description' => 'Usa esta plantilla cuando algo dejo de funcionar o afecta el trabajo.',
                'fields' => [
                    ['label' => 'Mensaje de error', 'type' => 'text', 'required' => false],
                    ['label' => 'Impacto', 'type' => 'select', 'required' => true, 'options' => ['Solo yo', 'Mi area', 'Toda la empresa']],
                ],
            ],
            'requerimiento' => [
                'name' => 'Requerimiento de servicio',
                'description' => 'Solicitudes de apoyo, equipo o servicios nuevos.',
                'fields' => [
                    ['label' => 'Recurso solicitado', 'type' => 'text', 'required' => true],
                    ['label' => 'Justificacion', 'type' => 'textarea', 'required' => false],
                ],
            ],
            'acceso' => [
                'name' => 'Solicitud de acceso',
                'description' => 'Permisos, carpetas, cuentas o plataformas.',
                'fields' => [
                    ['label' => 'Sistema o carpeta', 'type' => 'text', 'required' => true],
                    ['label' => 'Nivel de acceso', 'type' => 'select', 'required' => true, 'options' => ['Lectura', 'Edicion', 'Administrador']],
                ],
            ],
            'mantenimiento' => [
                'name' => 'Mantenimiento',
                'description' => 'Revision preventiva o correctiva de equipos y servicios.',
                'fields' => [
                    ['label' => 'Fecha sugerida', 'type' => 'date', 'required' => false],
                    ['label' => 'Tipo de mantenimiento', 'type' => 'select', 'required' => true, 'options' => ['Preventivo', 'Correctivo', 'Revision']],
                ],
            ],
            'consulta' => [
                'name' => 'Consulta tecnica',
                'description' => 'Preguntas, dudas o aclaraciones tecnicas.',
                'fields' => [
                    ['label' => 'Tema de consulta', 'type' => 'text', 'required' => true],
                ],
            ],
            'cambio' => [
                'name' => 'Solicitud de cambio',
                'description' => 'Cambios planificados de equipo, servicio o configuracion.',
                'fields' => [
                    ['label' => 'Cambio solicitado', 'type' => 'textarea', 'required' => true],
                    ['label' => 'Fecha deseada', 'type' => 'date', 'required' => false],
                ],
            ],
        ];
    }
}
