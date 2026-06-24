<?php
// view/medico/atender_cita.php
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-800 text-primario m-0">Atención Médica</h2>
            <p class="text-muted-custom">Consulta actual.</p>
        </div>
        <a href="MedicoController.php?action=citas_pendientes" class="btn-secondary-custom">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <!-- Info del Paciente -->
    <div class="card-custom mb-4 bg-primario-light border-primary border-opacity-25">
        <div class="card-body-custom py-3">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <span class="text-muted-custom small d-block">Paciente:</span>
                    <h5 class="fw-700 text-primario m-0"><?= $cita['paciente_nombre'] . ' ' . $cita['paciente_apellido'] ?></h5>
                </div>
                <div class="col-md-3">
                    <span class="text-muted-custom small d-block">Cédula:</span>
                    <span class="fw-600"><?= $cita['paciente_cedula'] ?></span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted-custom small d-block">Fecha y Hora:</span>
                    <span class="fw-600"><?= date('d/m/Y', strtotime($cita['fecha'])) ?> - <?= date('h:i A', strtotime($cita['hora'])) ?></span>
                </div>
                <div class="col-md-5 text-end">
                    <a href="MedicoController.php?action=agendar_seguimiento&id_paciente=<?= $cita['id_paciente'] ?>" class="btn btn-sm btn-primary-custom me-2" target="_blank">
                        <i class="bi bi-calendar-plus"></i> Agendar Seguimiento
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-info me-2" data-bs-toggle="modal" data-bs-target="#historialModal">
                        <i class="bi bi-clock-history"></i> Historial
                    </button>
                    <!-- NUEVO: Botón para reagendar cita activa -->
                    <button type="button" class="btn btn-sm btn-warning shadow-sm" onclick="abrirModalReagendarActual(<?= $cita['id_cita'] ?>)">
                        <i class="bi bi-calendar-event"></i> Reagendar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario por pasos -->
    <div class="card-custom">
        <div class="card-body-custom p-4">
            
            <!-- Indicador de pasos -->
            <div class="steps-indicator">
                <div class="step-item active" id="indicator-step1">
                    <div class="step-circle">1</div>
                    <span class="step-label">Diagnóstico</span>
                </div>
                <div class="step-connector" id="connector-1"></div>
                <div class="step-item" id="indicator-step2">
                    <div class="step-circle">2</div>
                    <span class="step-label">Receta Médica</span>
                </div>
            </div>

            <form action="MedicoController.php?action=atender_cita&id_cita=<?= $id_cita ?>" method="POST" id="formAtencion">
                
                <!-- PASO 1: Diagnóstico -->
                <div id="step-diagnostico" class="step-content active">
                    <div class="form-group-custom">
                        <label for="diagnostico" class="fs-5 text-primario">
                            <i class="bi bi-clipboard2-pulse"></i> Diagnóstico Clínico <span class="required">*</span>
                        </label>
                        <p class="small text-muted-custom">Describa los síntomas, observaciones y diagnóstico del paciente.</p>
                        <textarea class="form-control form-control-custom" id="diagnostico" name="diagnostico" rows="6" required></textarea>
                    </div>
                    
                    <div class="text-end mt-4">
                        <button type="button" class="btn-primary-custom" id="btnNextStep">
                            Siguiente: Receta Médica <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <!-- PASO 2: Receta -->
                <div id="step-receta" class="step-content">
                    <div class="form-group-custom">
                        <label for="receta_medica" class="fs-5 text-primario">
                            <i class="bi bi-capsule"></i> Receta Médica e Indicaciones <span class="required">*</span>
                        </label>
                        <p class="small text-muted-custom">Especifique los medicamentos, dosis y tratamiento a seguir.</p>
                        <textarea class="form-control form-control-custom" id="receta_medica" name="receta_medica" rows="6" required></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn-secondary-custom" id="btnPrevStep">
                            <i class="bi bi-arrow-left"></i> Volver a Diagnóstico
                        </button>
                        <button type="submit" id="btnFinalizar" class="btn-success-custom form-confirm" data-confirm-msg="¿Está seguro de finalizar la atención? La cita pasará a estado 'Atendida' y no podrá ser modificada." data-confirm-type="success">
                            <i class="bi bi-check2-circle"></i> Finalizar Atención
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- Modal Historial Previsto -->
<div class="modal fade" id="historialModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primario-light">
                <h5 class="modal-title text-primario"><i class="bi bi-journal-medical"></i> Consultas Previas (Conmigo)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($historialPrevio)): ?>
                    <div class="empty-state py-3">
                        <i class="bi bi-folder-x fs-2"></i>
                        <h6>No hay historial previo</h6>
                        <p class="small">Es la primera vez que atiende a este paciente.</p>
                    </div>
                <?php else: ?>
                    <div class="accordion" id="accordionHistorial">
                        <?php foreach ($historialPrevio as $index => $hist): ?>
                            <div class="accordion-item mb-2 border rounded">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed bg-light text-dark fw-600" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $index ?>">
                                        Consulta: <?= date('d/m/Y', strtotime($hist['fecha'])) ?>
                                    </button>
                                </h2>
                                <div id="collapse<?= $index ?>" class="accordion-collapse collapse" data-bs-parent="#accordionHistorial">
                                    <div class="accordion-body">
                                        <h6 class="text-primario fw-700 mb-1">Diagnóstico:</h6>
                                        <p class="small bg-white p-2 border rounded mb-3"><?= nl2br(htmlspecialchars($hist['diagnostico'])) ?></p>
                                        
                                        <h6 class="text-primario fw-700 mb-1">Receta Médica:</h6>
                                        <p class="small bg-white p-2 border rounded mb-0"><?= nl2br(htmlspecialchars($hist['receta_medica'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnNext = document.getElementById('btnNextStep');
    const btnPrev = document.getElementById('btnPrevStep');
    const stepDiag = document.getElementById('step-diagnostico');
    const stepRec = document.getElementById('step-receta');
    const ind1 = document.getElementById('indicator-step1');
    const ind2 = document.getElementById('indicator-step2');
    const conn = document.getElementById('connector-1');
    const txtDiag = document.getElementById('diagnostico');

    // Validación estricta: No puede avanzar sin llenar diagnóstico
    btnNext.addEventListener('click', function() {
        if (txtDiag.value.trim() === '') {
            txtDiag.classList.add('is-invalid');
            alert('Debe completar el diagnóstico antes de recetar medicamentos.');
            txtDiag.focus();
            return;
        }
        
        txtDiag.classList.remove('is-invalid');
        
        // Cambiar vista
        stepDiag.classList.remove('active');
        stepRec.classList.add('active');
        
        // Cambiar indicadores
        ind1.classList.replace('active', 'completed');
        conn.classList.add('completed');
        ind2.classList.add('active');
    });

    btnPrev.addEventListener('click', function() {
        // Cambiar vista
        stepRec.classList.remove('active');
        stepDiag.classList.add('active');
        
        // Cambiar indicadores
        ind2.classList.remove('active');
        conn.classList.remove('completed');
        ind1.classList.replace('completed', 'active');
    });

    // FIX: Extraer la modal al body para evitar conflicto de backdrop (Pantalla gris)
    const modalHistorial = document.getElementById('historialModal');
    if (modalHistorial) {
        document.body.appendChild(modalHistorial);
    }

    // FIX: Prevenir Doble Submit con AJAX (Fetch)
    const formAtencion = document.getElementById('formAtencion');
    const btnFinalizar = document.getElementById('btnFinalizar');

    if (formAtencion && btnFinalizar) {
        // Remover clase form-confirm para manejar nosotros el evento
        btnFinalizar.classList.remove('form-confirm');
        
        formAtencion.addEventListener('submit', function(e) {
            e.preventDefault();

            if (!confirm("¿Está seguro de finalizar la atención? La cita pasará a estado 'Atendida' y no podrá ser modificada.")) {
                return;
            }

            // Deshabilitar botón y mostrar spinner
            btnFinalizar.disabled = true;
            const originalText = btnFinalizar.innerHTML;
            btnFinalizar.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Procesando...';

            const formData = new FormData(formAtencion);

            fetch(formAtencion.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (response.ok) {
                    window.location.href = "MedicoController.php?action=citas_pendientes&msg=" + encodeURIComponent("Atención finalizada con éxito.");
                } else {
                    alert("Error al finalizar la atención.");
                    btnFinalizar.disabled = false;
                    btnFinalizar.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error("Error:", error);
                alert("Error de conexión. Intente nuevamente.");
                btnFinalizar.disabled = false;
                btnFinalizar.innerHTML = originalText;
            });
        });
    }
});
</script>
