<?php
// view/paciente/historial.php
?>
<div class="fade-in-up">
    <div class="mb-4">
        <h2 class="fw-800 text-primario m-0">Mi Historial Médico</h2>
        <p class="text-muted-custom">Registro de todas sus atenciones, diagnósticos y recetas.</p>
    </div>

    <?php if (empty($historial)): ?>
        <div class="card-custom">
            <div class="card-body-custom">
                <div class="empty-state py-5">
                    <i class="bi bi-file-earmark-medical fs-1 text-muted opacity-50"></i>
                    <h5 class="mt-3">Historial Vacío</h5>
                    <p>Aún no ha tenido consultas médicas que generen un historial.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="timeline-container ps-3 mt-4">
            <?php foreach ($historial as $index => $atencion): ?>
                <div class="timeline-item position-relative pb-4" style="<?= $index !== count($historial)-1 ? 'border-left: 2px solid var(--color-primario-light);' : '' ?>">
                    <!-- Timeline Dot -->
                    <div class="timeline-dot position-absolute bg-primary rounded-circle" style="width: 14px; height: 14px; left: -8px; top: 0; box-shadow: 0 0 0 4px white;"></div>
                    
                    <div class="ps-4">
                        <!-- Cabecera de la Atención -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 bg-white p-3 rounded shadow-sm border border-light">
                            <div>
                                <h6 class="fw-800 text-primario mb-1">
                                    <i class="bi bi-calendar-check me-1"></i> Consulta del <?= date('d M Y', strtotime($atencion['fecha'])) ?>
                                </h6>
                                <span class="text-muted-custom small d-flex align-items-center gap-2">
                                    <span><i class="bi bi-clock"></i> <?= date('h:i A', strtotime($atencion['hora'])) ?></span>
                                    <span>|</span>
                                    <span><i class="bi bi-person-badge"></i> Dr. <?= $atencion['medico_nombre'] . ' ' . $atencion['medico_apellido'] ?> (<?= $atencion['medico_especialidad'] ?>)</span>
                                </span>
                            </div>
                            <!-- Botón Ficha Individual -->
                            <a href="PacienteController.php?action=ficha_cita&id_atencion=<?= $atencion['id_atencion'] ?>" class="btn btn-sm btn-outline-primary tooltip-custom mt-2 mt-sm-0" data-tooltip="Ver Ficha Detallada / PDF">
                                <i class="bi bi-file-earmark-pdf"></i> Ver Ficha
                            </a>
                        </div>

                        <!-- Contenido Expandible -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-light rounded border h-100">
                                    <h6 class="text-muted fw-700 mb-2 border-bottom pb-2"><i class="bi bi-clipboard2-pulse"></i> Diagnóstico</h6>
                                    <p class="small mb-0 text-dark"><?= nl2br(htmlspecialchars($atencion['diagnostico'])) ?></p>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-primario-light border border-primary border-opacity-25 rounded h-100">
                                    <h6 class="text-primario fw-700 mb-2 border-bottom border-primary border-opacity-25 pb-2"><i class="bi bi-capsule"></i> Receta Médica</h6>
                                    <p class="small mb-0 text-dark"><?= nl2br(htmlspecialchars($atencion['receta_medica'])) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
