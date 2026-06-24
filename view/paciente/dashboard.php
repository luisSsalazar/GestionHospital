<?php
// view/paciente/dashboard.php
?>
<div class="row fade-in">
    <div class="col-12 mb-4">
        <h2 class="fw-800 text-primario">Hola, <?= $nombreUsuario ?></h2>
        <p class="text-muted-custom">Bienvenido a su portal de salud personal.</p>
    </div>
</div>

<div class="row mb-4 fade-in-up fade-in-delay-1">
    <div class="col-md-6 mb-3">
        <div class="stat-card bg-primario-light border border-primary border-opacity-25">
            <div class="stat-icon bg-primary">
                <i class="bi bi-calendar-event"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value text-primario count-up"><?= count($pendientes) ?></div>
                <div class="stat-label text-primario fw-600">Citas Próximas</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="stat-card bg-exito-light border border-success border-opacity-25">
            <div class="stat-icon bg-success">
                <i class="bi bi-journal-medical"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value text-exito count-up"><?= count($atendidas) ?></div>
                <div class="stat-label text-exito fw-600">Consultas Históricas</div>
            </div>
        </div>
    </div>
</div>

<div class="row fade-in-up fade-in-delay-2">
    <!-- Próximas Citas -->
    <div class="col-lg-8 mb-4">
        <div class="card-custom h-100 border-start border-4 border-primary">
            <div class="card-header-custom d-flex justify-content-between align-items-center">
                <h5 class="m-0"><i class="bi bi-clock-history text-primario"></i> Sus Próximas Citas</h5>
                <a href="PacienteController.php?action=mis_citas" class="btn btn-sm btn-outline-primary">Ver todas</a>
            </div>
            <div class="card-body-custom p-0">
                <?php if (empty($pendientes)): ?>
                    <div class="empty-state">
                        <i class="bi bi-calendar-check text-muted opacity-50"></i>
                        <h5>No tiene citas pendientes</h5>
                        <p>¿Necesita ver a un médico? Puede agendar una cita ahora mismo.</p>
                        <a href="PacienteController.php?action=agendar_cita" class="btn-primary-custom mt-2">
                            <i class="bi bi-calendar-plus"></i> Agendar Nueva Cita
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Médico</th>
                                    <th>Especialidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($pendientes, 0, 5) as $cita): // Mostrar max 5 ?>
                                    <tr>
                                        <td class="fw-700"><?= date('d M Y', strtotime($cita['fecha'])) ?></td>
                                        <td class="text-primario fw-600"><?= date('h:i A', strtotime($cita['hora'])) ?></td>
                                        <td>Dr. <?= $cita['medico_nombre'] . ' ' . $cita['medico_apellido'] ?></td>
                                        <td class="small text-muted-custom"><?= $cita['medico_especialidad'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Accesos Rápidos -->
    <div class="col-lg-4 mb-4">
        <div class="card-custom h-100">
            <div class="card-header-custom">
                <h5 class="m-0"><i class="bi bi-lightning-charge text-warning"></i> Accesos Rápidos</h5>
            </div>
            <div class="card-body-custom">
                <div class="d-grid gap-3">
                    <a href="PacienteController.php?action=agendar_cita" class="btn btn-lg btn-outline-primary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-calendar-plus me-2"></i> Agendar Cita</span>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                    <a href="PacienteController.php?action=historial" class="btn btn-lg btn-outline-success text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-journal-text me-2"></i> Ver Historial</span>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                    <!-- Modal Profile Trigger -->
                    <button type="button" class="btn btn-lg btn-outline-secondary text-start d-flex justify-content-between align-items-center" data-bs-toggle="modal" data-bs-target="#perfilModal">
                        <span><i class="bi bi-person-vcard me-2"></i> Mi Perfil</span>
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Perfil -->
<div class="modal fade" id="perfilModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 overflow-hidden position-relative">
            <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index: 10;"></button>
            <div class="bg-primario text-white p-4 text-center">
                <div class="rounded-circle bg-white text-primario d-inline-flex justify-content-center align-items-center mb-3 fw-bold shadow" style="width: 80px; height: 80px; font-size: 2rem;">
                    <?= $iniciales ?>
                </div>
                <h4 class="fw-800 m-0"><?= $paciente['nombre'] . ' ' . $paciente['apellido'] ?></h4>
                <span class="opacity-75 small">Paciente Registrado</span>
            </div>
            <div class="p-4 bg-light">
                <ul class="list-group list-group-flush rounded shadow-sm">
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted fw-600"><i class="bi bi-person-badge me-2"></i> Cédula</span>
                        <span class="fw-700 text-dark"><?= $paciente['cedula'] ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted fw-600"><i class="bi bi-envelope me-2"></i> Email</span>
                        <span class="text-dark"><?= $paciente['email'] ?: 'No registrado' ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted fw-600"><i class="bi bi-telephone me-2"></i> Teléfono</span>
                        <span class="text-dark"><?= $paciente['telefono'] ?: 'No registrado' ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                        <span class="text-muted fw-600"><i class="bi bi-geo-alt me-2"></i> Dirección</span>
                        <span class="text-dark"><?= $paciente['direccion'] ?: 'No registrada' ?></span>
                    </li>
                </ul>
            </div>
            <div class="modal-footer bg-light border-0 pt-0 justify-content-center">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
    // FIX: Extraer la modal al body para evitar conflicto de backdrop (Pantalla gris)
    document.addEventListener('DOMContentLoaded', function() {
        const perfilModal = document.getElementById('perfilModal');
        if (perfilModal) {
            document.body.appendChild(perfilModal);
        }
    });
</script>
