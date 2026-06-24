<?php
// view/medico/dashboard.php
?>
<div class="row fade-in">
    <div class="col-12 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-800 text-primario m-0">Bienvenido, Dr. <?= $nombreUsuario ?></h2>
            <p class="text-muted-custom m-0 mt-1">Resumen de su jornada laboral.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary shadow-sm" onclick="descargarHistorialGlobal()">
                <i class="bi bi-file-earmark-pdf"></i> Descargar Historial Global
            </button>
            <a href="MedicoController.php?action=agendar_seguimiento" class="btn btn-primary shadow-sm">
                <i class="bi bi-calendar-plus"></i> Agendar Cita a Paciente
            </a>
        </div>
    </div>
</div>

<div class="row mb-4 fade-in-up fade-in-delay-1">
    <div class="col-md-6 mb-3">
        <div class="stat-card">
            <div class="stat-icon bg-warning">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value count-up"><?= $totalPendientes ?></div>
                <div class="stat-label">Citas Pendientes</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="stat-card">
            <div class="stat-icon bg-success">
                <i class="bi bi-check2-all"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value count-up"><?= $totalAtendidas ?></div>
                <div class="stat-label">Pacientes Atendidos</div>
            </div>
        </div>
    </div>
</div>

<div class="card-custom fade-in-up fade-in-delay-2">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
        <h5 class="m-0"><i class="bi bi-list-check text-primario"></i> Próximas Citas (Hoy)</h5>
        <a href="MedicoController.php?action=citas_pendientes" class="btn btn-sm btn-outline-primary">Ver todas</a>
    </div>
    <div class="card-body-custom p-0">
        <?php
        // Filtrar citas pendientes de hoy
        $hoy = date('Y-m-d');
        $citasHoy = array_filter($citasPendientes, function($c) use ($hoy) {
            return $c['fecha'] === $hoy;
        });

        if (empty($citasHoy)): ?>
            <div class="empty-state">
                <i class="bi bi-cup-hot"></i>
                <h5>No hay citas para hoy</h5>
                <p>No tiene citas pendientes programadas para el día de hoy.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Hora</th>
                            <th>Paciente</th>
                            <th>Cédula</th>
                            <th class="text-center">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($citasHoy as $cita): ?>
                            <tr>
                                <td class="fw-700 text-primario"><?= date('h:i A', strtotime($cita['hora'])) ?></td>
                                <td class="fw-600"><?= $cita['paciente_nombre'] . ' ' . $cita['paciente_apellido'] ?></td>
                                <td class="text-muted-custom"><?= $cita['paciente_cedula'] ?></td>
                                <td class="text-center">
                                    <a href="MedicoController.php?action=atender_cita&id_cita=<?= $cita['id_cita'] ?>" class="btn btn-sm btn-success-custom">
                                        <i class="bi bi-stethoscope"></i> Atender
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
