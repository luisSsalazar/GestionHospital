<?php
// view/admin/dashboard.php
?>
<div class="row fade-in">
    <div class="col-12 mb-4">
        <h2 class="fw-800 text-primario">Bienvenido, <?= $nombreUsuario ?></h2>
        <p class="text-muted-custom">Resumen general del sistema hospitalario.</p>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid fade-in-up fade-in-delay-1">
    <div class="stat-card">
        <div class="stat-icon bg-primary">
            <i class="bi bi-person-badge"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value count-up"><?= $conteoRoles['Medico'] ?></div>
            <div class="stat-label">Médicos Activos</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-accent">
            <i class="bi bi-people"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value count-up"><?= $conteoRoles['Paciente'] ?></div>
            <div class="stat-label">Pacientes Registrados</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-success">
            <i class="bi bi-calendar-check"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value count-up"><?= $totalAtenciones ?></div>
            <div class="stat-label">Atenciones Realizadas</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-warning">
            <i class="bi bi-calendar-event"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value count-up"><?= count($citasHoy) ?></div>
            <div class="stat-label">Citas para Hoy</div>
        </div>
    </div>
</div>

<div class="row mt-4 fade-in-up fade-in-delay-2">
    <!-- Citas de Hoy -->
    <div class="col-lg-8 mb-4">
        <div class="card-custom h-100">
            <div class="card-header-custom">
                <h5><i class="bi bi-calendar-day text-primario"></i> Citas Programadas para Hoy</h5>
                <a href="AdminController.php?action=agendar_cita" class="btn-sm-custom btn-primary-custom">
                    <i class="bi bi-plus-lg"></i> Nueva Cita
                </a>
            </div>
            <div class="card-body-custom p-0">
                <?php if (empty($citasHoy)): ?>
                    <div class="empty-state">
                        <i class="bi bi-cup-hot"></i>
                        <h5>No hay citas para hoy</h5>
                        <p>El calendario está despejado por ahora.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>Hora</th>
                                    <th>Paciente</th>
                                    <th>Médico</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citasHoy as $cita): ?>
                                    <tr>
                                        <td class="fw-700"><?= date('h:i A', strtotime($cita['hora'])) ?></td>
                                        <td><?= $cita['paciente_nombre'] . ' ' . $cita['paciente_apellido'] ?></td>
                                        <td>Dr. <?= $cita['medico_apellido'] ?></td>
                                        <td><span class="badge-estado badge-confirmada">Confirmada</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Distribución de Citas -->
    <div class="col-lg-4 mb-4">
        <div class="card-custom h-100">
            <div class="card-header-custom">
                <h5><i class="bi bi-pie-chart text-primario"></i> Estado Histórico de Citas</h5>
            </div>
            <div class="card-body-custom">
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex justify-content-between align-items-center p-3 bg-exito-light rounded border border-success border-opacity-25">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-exito fs-4"></i>
                            <span class="fw-600 text-exito">Atendidas</span>
                        </div>
                        <span class="fs-4 fw-800 text-exito"><?= $conteoCitas['Atendida'] ?? 0 ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center p-3 bg-primario-light rounded border border-primary border-opacity-25">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-clock-fill text-primario fs-4"></i>
                            <span class="fw-600 text-primario">Confirmadas</span>
                        </div>
                        <span class="fs-4 fw-800 text-primario"><?= $conteoCitas['Confirmada'] ?? 0 ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center p-3 bg-error-light rounded border border-danger border-opacity-25">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-x-circle-fill text-error fs-4"></i>
                            <span class="fw-600 text-error">Canceladas</span>
                        </div>
                        <span class="fs-4 fw-800 text-error"><?= $conteoCitas['Cancelada'] ?? 0 ?></span>
                    </div>
                </div>
                
                <div class="mt-4 text-center">
                    <a href="AdminController.php?action=reportes" class="btn-secondary-custom w-100">
                        <i class="bi bi-bar-chart-fill"></i> Ver Reportes Detallados
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
