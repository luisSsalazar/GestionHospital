<?php
// view/admin/ayuda_modal.php
// Modal de ayuda específico para el rol Administrador
?>
<div class="modal fade" id="ayudaModal" tabindex="-1" aria-labelledby="ayudaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primario-light">
                <h5 class="modal-title text-primario fw-700" id="ayudaModalLabel">
                    <i class="bi bi-info-circle-fill me-2"></i> Ayuda del Sistema - Administrador
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                
                <div class="help-section">
                    <h6><i class="bi bi-people"></i> Gestión de Usuarios</h6>
                    <p>Como administrador, usted tiene el control total sobre las cuentas del sistema:</p>
                    <ul>
                        <li><strong>Crear Usuario:</strong> Ingrese a esta opción para registrar nuevos Pacientes o Médicos. Recuerde que a los médicos debe asignarles obligatoriamente una "Especialidad".</li>
                        <li><strong>Directorio:</strong> Puede ver la lista completa. Si necesita suspender el acceso a alguien, utilice el botón de cambiar estado (rojo/verde) en la columna de acciones. Un usuario inactivo no podrá iniciar sesión.</li>
                    </ul>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-calendar-event"></i> Agendamiento de Citas</h6>
                    <p>El agendamiento funciona en 2 pasos estrictos para garantizar la integridad de los datos:</p>
                    <ol>
                        <li>Ingrese la cédula del paciente en el buscador y presione "Buscar". El sistema validará si existe y está activo.</li>
                        <li>Una vez validado, seleccione el médico y la fecha. A la derecha aparecerá la <strong>Tabla de Disponibilidad</strong>. Las franjas verdes están disponibles, las rojas están ocupadas.</li>
                    </ol>
                    <p class="small text-muted-custom"><i class="bi bi-lightbulb text-warning"></i> Tip: Si el paciente no existe en el sistema, deberá crearlo primero en "Usuarios".</p>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-calendar-x"></i> Reagendamiento</h6>
                    <ul>
                        <li>Los médicos o pacientes pueden cancelar citas comunicándose con administración. Usted es el único rol autorizado para <strong>cancelar</strong> registros desde la base de datos (o reagendar los ya cancelados).</li>
                        <li>En la vista "Reagendar Canceladas" encontrará el historial de citas perdidas y podrá asignarles un nuevo turno con cualquier médico.</li>
                    </ul>
                </div>

                <hr class="text-muted opacity-25 my-4">

                <div class="help-section">
                    <h6><i class="bi bi-bar-chart"></i> Reportes</h6>
                    <p>La sección de reportes le muestra gráficos en tiempo real sobre el uso del sistema. Puede usar el botón <strong>"Exportar PDF"</strong> para generar un documento gerencial consolidado.</p>
                </div>

            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
