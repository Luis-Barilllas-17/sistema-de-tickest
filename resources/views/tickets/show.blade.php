<x-layouts.app heading="{{ $ticket->code }}">
    @php
        $statusLabels = [
            'pendiente_aprobacion' => 'Pendiente de aprobacion',
            'abierto' => 'Abierto',
            'asignado' => 'Asignado',
            'en_proceso' => 'En proceso',
            'en_espera' => 'En espera',
            'escalado' => 'Escalado',
            'resuelto' => 'Resuelto',
            'cerrado' => 'Cerrado',
            'rechazado' => 'Rechazado',
        ];
        $statusOptions = auth()->user()->isAdmin()
            ? $statusLabels
            : collect($statusLabels)->except(['pendiente_aprobacion', 'rechazado', 'cerrado'])->all();
        $canOperateTicket = auth()->user()->isAdmin() || $ticket->assignee_id === auth()->id();
        $roleLabels = ['admin' => 'Administrador', 'tecnico' => 'Tecnico', 'usuario' => 'Usuario'];
        $nameWithRole = fn ($user) => $user ? $user->name.' ('.($roleLabels[$user->role] ?? ucfirst($user->role)).')' : 'Sin asignar';
    @endphp

    @if(auth()->user()->isUser())
        <section class="user-result-wrap">
            <article class="ticket-status-card">
                <span class="ticket-code">{{ $ticket->code }}</span>
                <h1>Tu ticket fue recibido</h1>
                <p>{{ $ticket->description }}</p>

                <div class="status-ribbon {{ $ticket->status }}">
                    <span>Estado del ticket</span>
                    <strong>{{ $statusLabels[$ticket->status] ?? $ticket->status }}</strong>
                </div>

                <div class="support-person">
                    <span>Tecnico asignado</span>
                    @if($ticket->assignee)
                        <strong>{{ $ticket->assignee->name }}</strong>
                    @else
                        <strong class="loading-tech"><i></i> Pendiente de asignacion</strong>
                    @endif
                </div>

                <div class="ticket-summary-grid">
                    <div><span>Equipo</span><strong>{{ $ticket->equipment?->code ?? 'No aplica' }}</strong></div>
                    <div><span>Area</span><strong>{{ $ticket->area ?? 'No indicada' }}</strong></div>
                    <div><span>Telefono</span><strong>{{ $ticket->phone ?? 'No indicado' }}</strong></div>
                    <div><span>Tipo</span><strong>{{ ucfirst($ticket->request_type) }}</strong></div>
                </div>

                @if($ticket->dynamicValues->isNotEmpty())
                    <div class="dynamic-values-list">
                        @foreach($ticket->dynamicValues as $value)
                            <div><span>{{ $value->field->label }}</span><strong>{{ $value->value }}</strong></div>
                        @endforeach
                    </div>
                @endif

                @if($ticket->attachments->isNotEmpty())
                    <div class="ticket-attachments">
                        <div class="section-mini-head">
                            <strong>Imagenes adjuntas</strong>
                            <span>{{ $ticket->attachments->count() }}</span>
                        </div>
                        <div class="attachment-gallery">
                            @foreach($ticket->attachments as $attachment)
                                <a href="{{ asset($attachment->path) }}" target="_blank" rel="noopener" class="attachment-thumb">
                                    <img src="{{ asset($attachment->path) }}" alt="{{ $attachment->original_name }}">
                                    <span>{{ $attachment->original_name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="timeline compact-timeline">
                    @foreach($ticket->comments as $comment)
                        @continue($comment->is_internal)
                        <div class="comment">
                            <strong>{{ $comment->user->name }}</strong>
                            <small>{{ $comment->created_at->format('d/m/Y H:i') }}</small>
                            <p>{{ $comment->body }}</p>
                        </div>
                    @endforeach
                </div>

                @if($ticket->status === 'resuelto' && ! $ticket->survey)
                    <form class="survey-box" method="POST" action="{{ route('tickets.surveys.store', $ticket) }}">
                        @csrf
                        <div>
                            <strong>Valida la solucion</strong>
                            <p>Califica la atencion para cerrar automaticamente este ticket.</p>
                        </div>
                        <div class="rating-picker">
                            @for($rating = 5; $rating >= 1; $rating--)
                                <label>
                                    <input type="radio" name="rating" value="{{ $rating }}" required>
                                    <span>{{ $rating }}</span>
                                </label>
                            @endfor
                        </div>
                        <textarea name="comment" rows="3" maxlength="800" placeholder="Comentario opcional sobre el servicio"></textarea>
                        <button class="primary-button full" type="submit">Validar solucion y cerrar</button>
                    </form>
                @elseif($ticket->survey)
                    <div class="survey-box survey-result">
                        <strong>Servicio calificado: {{ $ticket->survey->rating }}/5</strong>
                        @if($ticket->survey->comment)
                            <p>{{ $ticket->survey->comment }}</p>
                        @endif
                    </div>
                @endif

                <form class="comment-box" method="POST" action="{{ route('tickets.comments.store', $ticket) }}">
                    @csrf
                    <textarea name="body" rows="3" placeholder="Agregar informacion para el tecnico..." required></textarea>
                    <div class="form-actions">
                        <button class="primary-button" type="submit">Comentar</button>
                    </div>
                </form>

                <a class="secondary-button full" href="{{ route('dashboard') }}">Volver al panel</a>
            </article>
        </section>
    @else
        <section class="ticket-detail">
            <article class="panel wide">
                <nav class="ticket-action-rail" aria-label="Acciones del ticket">
                    <a href="#seguimiento"><span>01</span> Seguimiento</a>
                    <a href="#evidencias"><span>02</span> Evidencias</a>
                    <a href="#aprobacion"><span>03</span> Aprobacion</a>
                    <a href="#solucion"><span>04</span> Solucion</a>
                </nav>

                <div class="detail-head">
                    <div>
                        <span class="ticket-code">{{ $ticket->code }}</span>
                        <h2>{{ $ticket->subject }}</h2>
                        <p>{{ $ticket->description }}</p>
                    </div>
                    <div class="stack">
                        <span class="badge {{ $ticket->priority }}">Prioridad: {{ $ticket->priority }}</span>
                        <span class="status {{ $ticket->status }}">Estado: {{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
                    </div>
                </div>

                <div class="ticket-summary-grid staff-summary">
                    <div><span>Solicitante</span><strong>{{ $nameWithRole($ticket->requester) }}</strong></div>
                    <div><span>Area</span><strong>{{ $ticket->area ?? 'No indicada' }}</strong></div>
                    <div><span>Telefono</span><strong>{{ $ticket->phone ?? 'No indicado' }}</strong></div>
                    <div><span>Equipo</span><strong>{{ $ticket->equipment?->code ?? 'No aplica' }}</strong></div>
                </div>

                @if($ticket->dynamicValues->isNotEmpty())
                    <div class="dynamic-values-list staff-dynamic-values">
                        @foreach($ticket->dynamicValues as $value)
                            <div><span>{{ $value->field->label }}</span><strong>{{ $value->value }}</strong></div>
                        @endforeach
                    </div>
                @endif

                <div id="evidencias" class="ticket-attachments staff-attachments {{ $ticket->attachments->isEmpty() ? 'empty-attachments' : '' }}">
                    <div class="section-mini-head">
                        <strong>Imagenes adjuntas</strong>
                        <span>{{ $ticket->attachments->count() }}</span>
                    </div>
                    @if($ticket->attachments->isNotEmpty())
                        <div class="attachment-gallery">
                            @foreach($ticket->attachments as $attachment)
                                <a href="{{ asset($attachment->path) }}" target="_blank" rel="noopener" class="attachment-thumb">
                                    <img src="{{ asset($attachment->path) }}" alt="{{ $attachment->original_name }}">
                                    <span>{{ $attachment->original_name }}</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="muted">Este ticket no tiene evidencias adjuntas.</p>
                    @endif
                </div>

                <div id="seguimiento" class="timeline timeline-board">
                    <div class="section-mini-head">
                        <strong>Linea de tiempo</strong>
                        <span>{{ $ticket->comments->count() }}</span>
                    </div>
                    @foreach($ticket->comments as $comment)
                        @continue($comment->is_internal && auth()->user()->isUser())
                        <div class="comment {{ $comment->is_internal ? 'internal-comment' : '' }}">
                            <strong>{{ $nameWithRole($comment->user) }}</strong>
                            <small>{{ $comment->created_at->format('d/m/Y H:i') }} @if($comment->is_internal) - interno @endif</small>
                            <p>{{ $comment->body }}</p>
                        </div>
                    @endforeach
                </div>

                <div id="solucion" class="solution-note">
                    <strong>Solucion o avance tecnico</strong>
                    <p>Agrega aqui diagnostico, tareas realizadas o solucion aplicada. Las notas internas quedan ocultas al usuario final.</p>
                </div>

                <form class="comment-box" method="POST" action="{{ route('tickets.comments.store', $ticket) }}">
                    @csrf
                    <textarea name="body" rows="4" placeholder="Agregar avance, diagnostico o solucion aplicada..." required></textarea>
                    <div class="form-actions">
                        <label class="check-row"><input name="is_internal" type="checkbox" value="1"> Nota interna</label>
                        <button class="primary-button" type="submit">Comentar</button>
                    </div>
                </form>
            </article>

            <aside class="panel" id="aprobacion">
                <div class="meta-list">
                    <div><span>Responsable</span><strong>{{ $nameWithRole($ticket->assignee) }}</strong></div>
                    <div><span>Categoria</span><strong>{{ $ticket->category }}</strong></div>
                    <div><span>Tipo de solicitud</span><strong>{{ ucfirst($ticket->request_type) }}</strong></div>
                    <div><span>Vence SLA</span><strong>{{ $ticket->sla_due_at?->format('d/m/Y H:i') }}</strong></div>
                    @if($ticket->survey)
                        <div><span>Calificacion</span><strong>{{ $ticket->survey->rating }}/5</strong></div>
                    @endif
                </div>

                <div class="linked-ticket-box">
                    <strong>Tickets relacionados</strong>
                    <div class="linked-ticket-list">
                        @forelse($ticketLinks as $link)
                            <div>
                                <a href="{{ route('tickets.show', $link['ticket']) }}">{{ $link['ticket']->code }} - {{ $link['ticket']->subject }}</a>
                                <span>{{ ucfirst($link['type']) }}</span>
                                <form method="POST" action="{{ route('tickets.links.destroy', $link['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Quitar</button>
                                </form>
                            </div>
                        @empty
                            <small>No hay relaciones todavia.</small>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('tickets.links.store', $ticket) }}" class="status-form">
                        @csrf
                        <label>
                            Relacionar ticket
                            <select name="related_ticket_id" required>
                                <option value="">Selecciona ticket</option>
                                @foreach($linkableTickets as $related)
                                    <option value="{{ $related->id }}">{{ $related->code }} - {{ $related->subject }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Tipo
                            <select name="type">
                                <option value="relacionado">Relacionado</option>
                                <option value="duplicado">Duplicado</option>
                                <option value="bloquea">Bloquea</option>
                            </select>
                        </label>
                        <label>Nota <input name="notes" maxlength="240" placeholder="Opcional"></label>
                        <button class="secondary-button full" type="submit">Relacionar</button>
                    </form>
                </div>

                @if(auth()->user()->isAdmin() && $ticket->status === 'pendiente_aprobacion')
                    <div class="approval-box">
                        <strong>Aprobacion del administrador</strong>
                        <p>Este ticket aun no entra a la cola tecnica hasta que lo apruebes.</p>
                        <form method="POST" action="{{ route('tickets.approve', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <button class="primary-button full" type="submit">Aprobar ticket</button>
                        </form>
                        <form method="POST" action="{{ route('tickets.reject', $ticket) }}" class="status-form">
                            @csrf
                            @method('PATCH')
                            <label>
                                Motivo de rechazo
                                <textarea name="reason" rows="3" minlength="5" maxlength="500" placeholder="Ej. Informacion insuficiente o solicitud fuera de alcance." required></textarea>
                            </label>
                            <button class="danger-button full" type="submit">Rechazar ticket</button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="status-form">
                    @csrf
                    @method('PATCH')
                    <label>
                        Asignar o escalar
                        <select name="assignee_id">
                            <option value="">Sin asignar</option>
                            @foreach($agents as $agent)
                                @if(auth()->user()->isTechnician() && $ticket->assignee_id === null && $agent->id !== auth()->id())
                                    @continue
                                @endif
                                <option value="{{ $agent->id }}" @selected($ticket->assignee_id === $agent->id)>{{ $nameWithRole($agent) }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if(auth()->user()->isAdmin())
                        <label>
                            Tiempo de espera
                            <select name="sla_hours">
                                <option value="">Mantener vencimiento actual</option>
                                <option value="4">4 horas</option>
                                <option value="8">8 horas</option>
                                <option value="12">12 horas</option>
                                <option value="24">24 horas</option>
                                <option value="48">48 horas</option>
                                <option value="72">72 horas</option>
                                <option value="96">96 horas</option>
                            </select>
                        </label>
                    @endif
                    <button class="primary-button full" type="submit">Guardar asignacion</button>
                </form>

                @if($canOperateTicket)
                    <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="status-form">
                        @csrf
                        @method('PATCH')
                        <label>
                            Cambiar estado
                            <select name="status">
                                @foreach($statusOptions as $status => $label)
                                    <option value="{{ $status }}" @selected($ticket->status === $status)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="secondary-button full" type="submit">Actualizar estado</button>
                    </form>
                    <a class="primary-button full" href="{{ route('tickets.edit', $ticket) }}">Editar ticket</a>
                @endif

                @if($canOperateTicket && ! in_array($ticket->status, ['pendiente_aprobacion', 'resuelto', 'cerrado', 'rechazado'], true))
                    <form method="POST" action="{{ route('tickets.reject', $ticket) }}" class="status-form reject-form">
                        @csrf
                        @method('PATCH')
                        <label>
                            Motivo para rechazar / no realizar
                            <textarea name="reason" rows="3" minlength="5" maxlength="500" placeholder="Explica por que no se realizo este ticket." required></textarea>
                        </label>
                        <button class="danger-button full" type="submit">Rechazar / no realizado</button>
                    </form>
                @endif
            </aside>
        </section>
    @endif
</x-layouts.app>
