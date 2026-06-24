<?php
// view/medico/citas_pendientes.php
?>
<div class="fade-in-up">
    <div class="mb-4">
        <h2 class="fw-800 text-primario m-0">Mis Citas Pendientes</h2>
        <p class="text-muted-custom">Lista de pacientes programados en estado "Confirmada".</p>
    </div>

    <div class="card-custom">
        <div class="card-body-custom p-0">
            <?php if (empty($citasPendientes)): ?>
                <div class="empty-state">
                    <i class="bi bi-check-circle text-exito" style="opacity: 1;"></i>
                    <h5 class="mt-3">Todo al día</h5>
                    <p>No tiene citas pendientes por atender.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Paciente</th>
                                <th>Cédula</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citasPendientes as $cita):
                                $esHoy = ($cita['fecha'] === date('Y-m-d'));
                                ?>
                                <tr class="<?= $esHoy ? 'bg-primario-light' : '' ?>">
                                    <td>
                                        <div class="fw-700 <?= $esHoy ? 'text-primario' : '' ?>">
                                            <?= date('d/m/Y', strtotime($cita['fecha'])) ?>
                                            <?php if ($esHoy): ?> <span class="badge bg-primary ms-1">Hoy</span> <?php endif; ?>
                                        </div>
                                        <div class="small text-muted-custom"><i class="bi bi-clock"></i>
                                            <?= date('h:i A', strtotime($cita['hora'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-600"><?= $cita['paciente_nombre'] . ' ' . $cita['paciente_apellido'] ?>
                                        </div>
                                    </td>
                                    <td class="text-muted-custom"><?= $cita['paciente_cedula'] ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="MedicoController.php?action=historial_paciente&id_paciente=<?= $cita['id_paciente'] ?>"
                                                class="btn btn-sm btn-outline-info tooltip-custom" data-tooltip="Ver Historial">
                                                <i class="bi bi-journal-medical"></i>
                                            </a>
                                            <a href="MedicoController.php?action=reagendar_cita&id_cita=<?= $cita['id_cita'] ?>&id_paciente=<?= $cita['id_paciente'] ?>"
                                                class="btn btn-sm btn-outline-warning tooltip-custom" data-tooltip="Reagendar">
                                                <i class="bi bi-calendar-range"></i>
                                            </a>
                                            <a href="MedicoController.php?action=atender_cita&id_cita=<?= $cita['id_cita'] ?>"
                                                class="btn btn-sm btn-success-custom">
                                                <i class="bi bi-stethoscope"></i> Atender
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Citas Canceladas (Para Reagendar) -->
    <div class="mt-5 mb-4">
        <h4 class="fw-800 text-warning m-0">Citas Canceladas</h4>
        <p class="text-muted-custom">Lista de citas canceladas que pueden ser reagendadas.</p>
    </div>

    <div class="card-custom border-warning border-opacity-50 border-2">
        <div class="card-body-custom p-0">
            <?php if (empty($citasCanceladas)): ?>
                <div class="empty-state">
                    <i class="bi bi-calendar-check text-success" style="opacity: 1;"></i>
                    <h5 class="mt-3">Sin citas canceladas</h5>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Fecha Original</th>
                                <th>Paciente</th>
                                <th>Cédula</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citasCanceladas as $cita): ?>
                                <tr>
                                    <td>
                                        <div class="fw-700 text-danger text-decoration-line-through">
                                            <?= date('d/m/Y', strtotime($cita['fecha'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-600"><?= $cita['paciente_nombre'] . ' ' . $cita['paciente_apellido'] ?>
                                        </div>
                                    </td>
                                    <td class="text-muted-custom"><?= $cita['paciente_cedula'] ?></td>
                                    <td class="text-center">
                                        <a href="MedicoController.php?action=reagendar_cita&id_cita=<?= $cita['id_cita'] ?>&id_paciente=<?= $cita['id_paciente'] ?>"
                                            class="btn btn-sm btn-warning tooltip-custom" data-tooltip="Reagendar">
                                            <i class="bi bi-calendar-range"></i> Reagendar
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
</div>