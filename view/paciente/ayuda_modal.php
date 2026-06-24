<?php
// view/paciente/ayuda_modal.php
?>
<div class="modal fade" id="ayudaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primario-light">
                <h5 class="modal-title text-primario fw-700">
                    <i class="bi bi-info-circle-fill me-2"></i> Ayuda del Sistema - Paciente
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                
                <div class="help-section">
                    <h6><i class="bi bi-calendar-plus"></i> ¿Cómo Agendar una Cita?</h6>
                    <ol>
                        <li>Diríjase al menú <strong>"Agendar Cita"</strong>.</li>
                        <li>Seleccione al médico de su preferencia. El sistema filtrará automáticamente su especialidad.</li>
                        <li>Seleccione la fecha deseada. El sistema cargará los horarios disponibles del médico en el panel derecho.</li>
                        <li>Haga clic en un bloque horario <strong>verde</strong> (Libre) y presione confirmar.</li>
                    </ol>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-calendar-x"></i> Cancelar o Reagendar</h6>
                    <p>Si requiere cancelar una cita o cambiar de horario y la cita ya está confirmada, por favor comuníquese por vía telefónica con <strong>Administración</strong>, ya que ellos son los únicos autorizados para procesar este cambio.</p>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-journal-medical"></i> Mi Historial y Fichas Médicas</h6>
                    <p>En "Mi Historial" encontrará un resumen de todas las atenciones médicas que ha recibido. Si requiere imprimir o guardar la receta médica, haga clic en <strong>"Ver Ficha"</strong> y utilice el botón <strong>"Descargar PDF"</strong>.</p>
                </div>

            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
