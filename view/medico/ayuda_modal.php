<?php
// view/medico/ayuda_modal.php
?>
<div class="modal fade" id="ayudaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primario-light">
                <h5 class="modal-title text-primario fw-700">
                    <i class="bi bi-info-circle-fill me-2"></i> Ayuda del Sistema - Médico
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                
                <div class="help-section">
                    <h6><i class="bi bi-card-checklist"></i> Citas Pendientes</h6>
                    <p>En su panel principal y en la pestaña "Citas Pendientes" verá la lista de pacientes agendados para usted en estado Confirmado.</p>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-stethoscope"></i> Atención Médica (Proceso Secuencial)</h6>
                    <p>Para atender a un paciente, haga clic en "Atender". El sistema requiere seguir un flujo estricto:</p>
                    <ol>
                        <li><strong>Paso 1: Diagnóstico.</strong> Debe registrar obligatoriamente los hallazgos médicos antes de poder avanzar.</li>
                        <li><strong>Paso 2: Receta.</strong> Solo después de diagnosticar, podrá emitir la receta médica.</li>
                        <li>Al finalizar, la cita se marcará automáticamente como "Atendida" y desaparecerá de sus pendientes, pasando al historial.</li>
                    </ol>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-journal-medical"></i> Privacidad de Historiales</h6>
                    <p>Por políticas de privacidad, usted solo tiene acceso al historial de atenciones que el paciente haya tenido <strong>exclusivamente con usted</strong>. No podrá visualizar diagnósticos emitidos por otros colegas.</p>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-calendar-plus"></i> Seguimiento y Reagendamiento</h6>
                    <ul>
                        <li><strong>Seguimiento:</strong> Desde el historial de un paciente, puede agendarle directamente una nueva cita para control.</li>
                        <li><strong>Reagendar:</strong> Si por algún motivo no puede atender una cita pendiente, utilice el botón "Reagendar" para asignarle un nuevo horario. Esto liberará su franja actual y reservará la nueva.</li>
                    </ul>
                </div>

            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
