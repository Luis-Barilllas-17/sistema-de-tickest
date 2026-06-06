<x-layouts.app heading="Reportes">
    <section class="quality-reports-page">
        <section class="quality-report-hero panel wide">
            <div>
                <span class="eyebrow">Calidad del servicio</span>
                <h2>Rendimiento tecnico y cumplimiento</h2>
                <p>Indicadores para revisar SLA, trazabilidad, aprobaciones, resolucion y carga del equipo tecnico.</p>
            </div>
            <div class="quality-hero-score">
                <span>SLA</span>
                <strong>{{ $metrics['sla'] }}%</strong>
                <small>Cierres dentro del tiempo</small>
            </div>
        </section>

        <section class="metric-grid role-metrics report-kpis">
            <article class="metric accent-blue"><span>Total tickets</span><strong>{{ $metrics['total'] }}</strong></article>
            <article class="metric accent-amber"><span>Activos</span><strong>{{ $metrics['activos'] }}</strong></article>
            <article class="metric accent-red"><span>Vencidos SLA</span><strong>{{ $metrics['vencidos'] }}</strong></article>
            <article class="metric accent-green"><span>Prom. resolucion</span><strong>{{ $metrics['promedio'] }}</strong></article>
            <article class="metric accent-blue"><span>Satisfaccion</span><strong>{{ $metrics['satisfaccion'] }}/5</strong></article>
            <article class="metric accent-green"><span>Encuestas</span><strong>{{ $metrics['encuestas'] }}</strong></article>
        </section>

        <section class="quality-report-grid">
            <article class="panel quality-chart-panel">
                <div class="panel-head block-head">
                    <div>
                        <h2>Movimiento mensual</h2>
                        <p class="muted">Comparacion de tickets creados, resueltos y vencidos en los ultimos meses.</p>
                    </div>
                </div>

                <div class="monthly-quality-chart">
                    @foreach($monthly as $month)
                        <div class="month-column">
                            <div class="month-bars">
                                <i class="total" title="Total" style="--bar: {{ round(($month['total'] / $maxMonthly) * 100) }}%"></i>
                                <i class="resolved" title="Resueltos" style="--bar: {{ round(($month['resueltos'] / $maxMonthly) * 100) }}%"></i>
                                <i class="overdue" title="Vencidos" style="--bar: {{ round(($month['vencidos'] / $maxMonthly) * 100) }}%"></i>
                            </div>
                            <strong>{{ $month['label'] }}</strong>
                            <small>{{ $month['total'] }} tickets</small>
                        </div>
                    @endforeach
                </div>

                <div class="chart-legend">
                    <span><i class="total"></i>Total</span>
                    <span><i class="resolved"></i>Resueltos</span>
                    <span><i class="overdue"></i>Vencidos</span>
                </div>
            </article>

            <article class="panel quality-compliance-panel">
                <div class="panel-head block-head">
                    <div>
                        <h2>Cumplimiento de calidad</h2>
                        <p class="muted">Puntos utiles para auditoria interna, seguimiento y mejora continua.</p>
                    </div>
                </div>

                <div class="quality-score-grid">
                    @foreach($quality as $item)
                        <div class="quality-score-card">
                            <div class="quality-ring" style="--value: {{ $item['value'] }}%">
                                <strong>{{ $item['value'] }}%</strong>
                            </div>
                            <div>
                                <h3>{{ $item['label'] }}</h3>
                                <p>{{ $item['hint'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="panel technician-performance-panel">
            <div class="panel-head block-head">
                <div>
                    <h2>Rendimiento de tecnicos</h2>
                    <p class="muted">Carga, vencimientos, resolucion, SLA y puntaje operativo por tecnico.</p>
                </div>
                <span class="report-chip">{{ $metrics['tecnicos'] }} tecnicos activos</span>
            </div>

            <div class="technician-performance-grid">
                @forelse($performance as $technician)
                    <article class="performance-card">
                        <div class="performance-card-head">
                            <span class="avatar-chip">{{ strtoupper(substr($technician['name'], 0, 2)) }}</span>
                            <div>
                                <h3>{{ $technician['name'] }}</h3>
                                <small>{{ $technician['area'] }} - {{ $technician['active'] ? 'Activo' : 'Inactivo' }}</small>
                            </div>
                            <strong class="quality-badge">{{ $technician['quality_score'] }}%</strong>
                        </div>

                        <div class="performance-stats">
                            <div><span>Asignados</span><strong>{{ $technician['assigned'] }}</strong></div>
                            <div><span>Activos</span><strong>{{ $technician['open'] }}</strong></div>
                            <div><span>Resueltos</span><strong>{{ $technician['resolved'] }}</strong></div>
                            <div><span>Vencidos</span><strong>{{ $technician['overdue'] }}</strong></div>
                            <div><span>Promedio</span><strong>{{ $technician['avg'] }}</strong></div>
                            <div><span>Servicio</span><strong>{{ $technician['rating'] }}/5</strong></div>
                        </div>

                        <div class="performance-bars">
                            <label>
                                <span>Resolucion <strong>{{ $technician['resolution_rate'] }}%</strong></span>
                                <i style="--bar: {{ $technician['resolution_rate'] }}%"></i>
                            </label>
                            <label>
                                <span>SLA <strong>{{ $technician['sla_rate'] }}%</strong></span>
                                <i style="--bar: {{ $technician['sla_rate'] }}%"></i>
                            </label>
                            <label>
                                <span>Puntaje calidad <strong>{{ $technician['quality_score'] }}%</strong></span>
                                <i style="--bar: {{ $technician['quality_score'] }}%"></i>
                            </label>
                        </div>
                    </article>
                @empty
                    <div class="empty-state">No hay tecnicos registrados para medir rendimiento.</div>
                @endforelse
            </div>
        </section>
    </section>
</x-layouts.app>
