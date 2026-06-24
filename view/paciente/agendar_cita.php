<?php
// view/paciente/agendar_cita.php
?>
<div class="fade-in-up">
    <div class="mb-4">
        <h2 class="fw-800 text-primario m-0">Agendar Nueva Cita</h2>
        <p class="text-muted-custom">Seleccione el especialista y el horario de su preferencia.</p>
    </div>

    <div class="row">
        <!-- Formulario de Selección -->
        <div class="col-lg-5 mb-4">
            <div class="card-custom h-100 border-start border-4 border-primario">
                <div class="card-body-custom">
                    
                    <form action="PacienteController.php?action=agendar_cita" method="POST" id="formAgendarPaciente">
                        <!-- El ID del paciente ya lo maneja el controlador con la sesión -->
                        <!-- hora_seleccionada la llena el JS -->
                        <input type="hidden" id="hora_seleccionada" name="hora" value="">
                        
                        <h5 class="text-primario mb-4 border-bottom pb-2">Datos de la Consulta</h5>

                        <div class="form-group-custom mb-4">
                            <label for="id_medico" class="fw-600">Seleccione el Médico Especialista <span class="required">*</span></label>
                            <select class="form-select form-control-custom form-select-lg shadow-sm" id="id_medico" name="id_medico" required>
                                <option value="">-- Elija un profesional --</option>
                                <?php foreach ($medicos as $medico): ?>
                                    <option value="<?= $medico['id_medico'] ?>">
                                        Dr. <?= $medico['nombre'] . ' ' . $medico['apellido'] ?> 
                                        - <?= $medico['especialidad'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group-custom mb-4">
                            <label for="fecha" class="fw-600">Fecha Deseada <span class="required">*</span></label>
                            <input type="date" class="form-control form-control-custom form-control-lg shadow-sm" id="fecha" name="fecha" min="<?= date('Y-m-d') ?>" required disabled>
                            <small class="text-muted mt-1 d-block"><i class="bi bi-info-circle"></i> Debe seleccionar el médico primero.</small>
                        </div>
                        
                        <div class="alert alert-info py-2 small d-none" id="info_seleccione_hora">
                            <i class="bi bi-arrow-right-circle-fill"></i> Por favor seleccione un horario en el panel derecho.
                        </div>
                        
                        <button type="submit" class="btn btn-lg btn-primary-custom w-100 mt-2 form-confirm" id="btnGuardarCita" disabled data-confirm-msg="¿Confirmar el agendamiento de esta cita?" data-confirm-type="success">
                            <i class="bi bi-calendar-check-fill"></i> Confirmar Cita
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Disponibilidad -->
        <div class="col-lg-7 mb-4">
            <div class="card-custom h-100">
                <div class="card-header-custom bg-light">
                    <h5 class="m-0"><i class="bi bi-clock-history text-primario"></i> Horarios Disponibles</h5>
                </div>
                <div class="card-body-custom">
                    
                    <div id="estado_disponibilidad" class="text-center py-5">
                        <i class="bi bi-calendar2-week text-muted opacity-25" style="font-size: 4rem;"></i>
                        <p class="mt-3 text-muted-custom fs-5">Complete los datos a la izquierda para ver los horarios.</p>
                    </div>
                    
                    <div id="loading_disponibilidad" class="d-none text-center py-5">
                        <div class="spinner-custom" style="width: 3rem; height: 3rem; border-width: 0.25em;"></div>
                        <p class="text-primario fw-600 mt-3">Buscando horarios...</p>
                    </div>
                    
                    <div id="contenedor_disponibilidad" class="d-none">
                        <div class="p-3 bg-primario-light rounded border border-primary border-opacity-25 mb-4 text-center">
                            <span class="text-primario fw-700" id="texto_fecha_disponibilidad"></span>
                        </div>
                        
                        <div class="d-flex justify-content-center gap-4 mb-4">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 16px; height: 16px; border-radius: 4px; background: var(--color-exito-light); border: 2px solid var(--color-exito);"></div>
                                <span class="fw-600 small">Libre</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 16px; height: 16px; border-radius: 4px; background: var(--color-error-light); border: 2px solid var(--color-error);"></div>
                                <span class="fw-600 small opacity-50">Ocupado</span>
                            </div>
                        </div>
                        
                        <!-- Contenedor dinámico -->
                        <div class="row row-cols-3 row-cols-md-4 g-3 justify-content-center" id="grid_horarios">
                            <!-- Inyectado por agendamiento.js -->
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</div>
