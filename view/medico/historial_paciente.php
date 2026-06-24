<?php
// view/medico/historial_paciente.php
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-800 text-primario m-0">Historial Clínico</h2>
            <p class="text-muted-custom">Registro de atenciones realizadas por usted a este paciente.</p>
        </div>
        <a href="MedicoController.php?action=citas_pendientes" class="btn-secondary-custom">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <!-- Info del Paciente -->
    <div class="card-custom mb-4 border-start border-4 border-primary">
        <div class="card-body-custom py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primario-light text-primario rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <i class="bi bi-person"></i>
                    </div>
                    <div>
                        <h5 class="fw-700 m-0"><?= $paciente['nombre'] . ' ' . $paciente['apellido'] ?></h5>
                        <span class="text-muted-custom small">CI: <?= $paciente['cedula'] ?></span>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn-outline-primary-custom" onclick="descargarFichaEvolucion(<?= $paciente['id_paciente'] ?>)">
                        <i class="bi bi-file-earmark-pdf"></i> Ficha de Evolución
                    </button>
                    <a href="MedicoController.php?action=agendar_seguimiento&id_paciente=<?= $paciente['id_paciente'] ?>" class="btn-primary-custom">
                        <i class="bi bi-calendar-plus"></i> Agendar Seguimiento
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Historial de Atenciones -->
    <h5 class="text-primario fw-700 mb-3"><i class="bi bi-clock-history"></i> Consultas Previas</h5>

    <?php if (empty($historial)): ?>
        <div class="card-custom">
            <div class="card-body-custom">
                <div class="empty-state py-4">
                    <i class="bi bi-folder-x"></i>
                    <h5>Sin historial</h5>
                    <p>Usted no ha registrado atenciones para este paciente aún.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($historial as $atencion): ?>
                <div class="col-12 mb-4">
                    <div class="card-custom h-100">
                        <div class="card-header-custom bg-primario-light border-bottom border-primary border-opacity-25">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-calendar2-check text-primario"></i>
                                <span class="fw-700 text-primario">Consulta del <?= date('d/m/Y', strtotime($atencion['fecha'])) ?> a las <?= date('h:i A', strtotime($atencion['hora'])) ?></span>
                            </div>
                        </div>
                        <div class="card-body-custom">
                            <div class="row">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <h6 class="fw-700 text-muted-custom mb-2"><i class="bi bi-clipboard2-pulse"></i> Diagnóstico</h6>
                                    <div class="p-3 bg-light rounded border h-100" style="font-size: 0.9rem;">
                                        <?= nl2br(htmlspecialchars($atencion['diagnostico'])) ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-700 text-muted-custom mb-2"><i class="bi bi-capsule"></i> Receta Médica</h6>
                                    <div class="p-3 bg-light rounded border h-100" style="font-size: 0.9rem;">
                                        <?= nl2br(htmlspecialchars($atencion['receta_medica'])) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
