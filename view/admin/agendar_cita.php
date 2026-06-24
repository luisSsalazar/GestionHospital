<?php
// view/admin/agendar_cita.php
?>
<div class="fade-in-up">
    <div class="mb-4">
        <h2 class="fw-800 text-primario m-0">Agendar Cita Médica</h2>
        <p class="text-muted-custom">Programe una nueva cita validando primero la cédula del paciente.</p>
    </div>

    <div class="row">
        <!-- Panel Izquierdo: Formulario -->
        <div class="col-lg-5 mb-4">
            <div class="card-custom h-100">
                <div class="card-body-custom">
                    
                    <!-- PASO 1: Buscar Paciente -->
                    <div id="step1" class="step-content active">
                        <h5 class="text-primario mb-3"><i class="bi bi-1-circle"></i> Buscar Paciente</h5>
                        
                        <div class="input-group mb-3">
                            <input type="text" id="buscar_cedula" class="form-control form-control-custom" placeholder="Ingrese número de cédula..." maxlength="10">
                            <button class="btn btn-primary-custom" type="button" id="btnBuscarPaciente">
                                <i class="bi bi-search"></i> Buscar
                            </button>
                        </div>
                        <div id="mensaje_busqueda" class="small mt-2"></div>
                        
                        <!-- Tarjeta de info del paciente encontrado -->
                        <div id="info_paciente" class="mt-4 p-3 bg-primario-light rounded border border-primary border-opacity-25" style="display: none;">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-700 text-primario mb-0" id="paciente_nombre"></h6>
                                <span class="badge-estado badge-activo small">Activo</span>
                            </div>
                            <div class="small text-muted-custom mb-1"><i class="bi bi-person-vcard"></i> C.I: <span id="paciente_ci"></span></div>
                            <div class="small text-muted-custom"><i class="bi bi-envelope"></i> <span id="paciente_email"></span></div>
                            
                            <button type="button" class="btn btn-sm btn-primary-custom w-100 mt-3" id="btnContinuarPaso2">
                                Continuar Agendamiento <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- PASO 2: Seleccionar Médico y Fecha -->
                    <div id="step2" class="step-content">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="text-primario m-0"><i class="bi bi-2-circle"></i> Datos de la Cita</h5>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnVolverPaso1">
                                <i class="bi bi-arrow-left"></i> Volver
                            </button>
                        </div>
                        
                        <form action="AdminController.php?action=agendar_cita" method="POST" id="formAgendarCita">
                            <input type="hidden" id="id_paciente" name="id_paciente" value="">
                            <input type="hidden" id="hora_seleccionada" name="hora" value="">
                            
                            <div class="form-group-custom">
                                <label for="id_medico">Seleccione Médico <span class="required">*</span></label>
                                <select class="form-select form-control-custom" id="id_medico" name="id_medico" required>
                                    <option value="">-- Seleccionar --</option>
                                    <?php foreach ($medicos as $medico): ?>
                                        <option value="<?= $medico['id_medico'] ?>">
                                            Dr. <?= $medico['nombre'] . ' ' . $medico['apellido'] ?> (<?= $medico['especialidad'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group-custom">
                                <label for="fecha">Fecha de la Cita <span class="required">*</span></label>
                                <!-- min=hoy para no agendar en el pasado -->
                                <input type="date" class="form-control form-control-custom" id="fecha" name="fecha" min="<?= date('Y-m-d') ?>" required disabled>
                            </div>
                            
                            <div class="alert alert-info py-2 small d-none" id="info_seleccione_hora">
                                <i class="bi bi-info-circle"></i> Seleccione una hora disponible en el panel derecho.
                            </div>
                            
                            <button type="submit" class="btn btn-primary-custom w-100 mt-2" id="btnGuardarCita" disabled>
                                <i class="bi bi-calendar-check"></i> Confirmar Cita
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
        
        <!-- Panel Derecho: Disponibilidad Horaria -->
        <div class="col-lg-7 mb-4">
            <div class="card-custom h-100">
                <div class="card-header-custom">
                    <h5><i class="bi bi-clock-history text-primario"></i> Disponibilidad Horaria</h5>
                </div>
                <div class="card-body-custom">
                    
                    <div id="estado_disponibilidad" class="text-center py-5">
                        <i class="bi bi-calendar2-week text-muted opacity-25" style="font-size: 3rem;"></i>
                        <p class="mt-3 text-muted-custom">Seleccione un médico y una fecha en el panel izquierdo para ver los horarios disponibles.</p>
                    </div>
                    
                    <div id="loading_disponibilidad" class="d-none text-center py-5">
                        <div class="spinner-custom"></div>
                        <p class="text-muted-custom mt-2">Consultando disponibilidad...</p>
                    </div>
                    
                    <div id="contenedor_disponibilidad" class="d-none">
                        <h6 class="fw-700 mb-3 text-center" id="texto_fecha_disponibilidad"></h6>
                        
                        <!-- Leyenda -->
                        <div class="d-flex justify-content-center gap-4 mb-4">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 15px; height: 15px; border-radius: 3px; background: var(--color-exito-light); border: 1px solid var(--color-exito);"></div>
                                <span class="small">Disponible</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 15px; height: 15px; border-radius: 3px; background: var(--color-error-light); border: 1px solid var(--color-error);"></div>
                                <span class="small">Reservada</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 15px; height: 15px; border-radius: 3px; background: var(--color-primario); border: 1px solid var(--color-primario);"></div>
                                <span class="small">Seleccionada</span>
                            </div>
                        </div>
                        
                        <!-- Grid de horas -->
                        <div class="row row-cols-2 row-cols-md-3 g-3" id="grid_horarios">
                            <!-- Se llena por AJAX -->
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</div>
