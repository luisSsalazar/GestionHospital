<?php
// view/paciente/ficha_cita.php
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-800 text-primario m-0">Ficha de Consulta</h2>
            <p class="text-muted-custom">Detalle individual de atención médica.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="PacienteController.php?action=historial" class="btn-secondary-custom">
                <i class="bi bi-arrow-left"></i> Volver al Historial
            </a>
            <a href="PacienteController.php?action=descargar_pdf&id_atencion=<?= $id_atencion ?>" class="btn-primary-custom" target="_blank">
                <i class="bi bi-download"></i> Descargar PDF
            </a>
        </div>
    </div>

    <!-- Contenedor estilo "hoja de papel" -->
    <div class="d-flex justify-content-center">
        <div class="bg-white p-5 shadow rounded border w-100" style="max-width: 800px; position: relative;">
            
            <!-- Marca de agua sutil -->
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.03; font-size: 15rem; pointer-events: none;">
                <i class="bi bi-hospital"></i>
            </div>

            <!-- Header -->
            <div class="text-center border-bottom border-2 border-dark pb-3 mb-4">
                <h3 class="fw-900 text-dark text-uppercase m-0">Sistema de Gestión Hospitalaria</h3>
                <p class="text-muted m-0">Reporte Clínico de Atención Individual</p>
            </div>

            <!-- Información General -->
            <div class="row mb-4 bg-light p-3 rounded">
                <div class="col-sm-6 mb-3 mb-sm-0">
                    <h6 class="fw-800 text-dark mb-1 border-bottom pb-1">Datos del Paciente</h6>
                    <div class="small text-dark"><strong>Nombre:</strong> <?= $atencion['paciente_nombre'] . ' ' . $atencion['paciente_apellido'] ?></div>
                    <div class="small text-dark"><strong>Cédula:</strong> <?= $atencion['paciente_cedula'] ?></div>
                </div>
                <div class="col-sm-6">
                    <h6 class="fw-800 text-dark mb-1 border-bottom pb-1">Datos del Médico</h6>
                    <div class="small text-dark"><strong>Nombre:</strong> Dr. <?= $atencion['medico_nombre'] . ' ' . $atencion['medico_apellido'] ?></div>
                    <div class="small text-dark"><strong>Especialidad:</strong> <?= $atencion['medico_especialidad'] ?></div>
                </div>
            </div>

            <!-- Fecha de atención -->
            <div class="d-flex justify-content-end mb-4">
                <div class="bg-dark text-white px-3 py-1 rounded small fw-600">
                    Atendido el: <?= date('d/m/Y', strtotime($atencion['fecha'])) ?> a las <?= date('h:i A', strtotime($atencion['hora'])) ?>
                </div>
            </div>

            <!-- Diagnóstico -->
            <div class="mb-4">
                <h5 class="fw-800 text-dark border-bottom border-dark pb-2"><i class="bi bi-clipboard2-pulse"></i> Diagnóstico Clínico</h5>
                <p class="text-dark" style="white-space: pre-line; line-height: 1.6; text-align: justify;">
                    <?= htmlspecialchars($atencion['diagnostico']) ?>
                </p>
            </div>

            <!-- Receta -->
            <div class="mb-5">
                <h5 class="fw-800 text-dark border-bottom border-dark pb-2"><i class="bi bi-capsule"></i> Receta Médica</h5>
                <p class="text-dark" style="white-space: pre-line; line-height: 1.6; text-align: justify;">
                    <?= htmlspecialchars($atencion['receta_medica']) ?>
                </p>
            </div>

            <!-- Footer firma -->
            <div class="mt-5 pt-5 text-center">
                <div class="mx-auto border-top border-dark pt-2" style="width: 250px;">
                    <p class="fw-700 m-0 text-dark">Firma del Médico</p>
                    <p class="small text-muted m-0">Dr. <?= $atencion['medico_nombre'] . ' ' . $atencion['medico_apellido'] ?></p>
                </div>
            </div>

        </div>
    </div>
</div>
