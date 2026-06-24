<?php
// view/admin/reagendar_cita.php
?>
<div class="fade-in-up">
    <div class="mb-4">
        <h2 class="fw-800 text-primario m-0">Reagendar Cita</h2>
        <p class="text-muted-custom">Busque un paciente por cédula para reagendar su cita pendiente o cancelada.</p>
    </div>

    <div class="row">
        <!-- Panel Izquierdo: Formulario -->
        <div class="col-lg-5 mb-4">
            <div class="card-custom h-100">
                <div class="card-body-custom">
                    
                    <!-- PASO 1: Buscar Paciente -->
                    <div id="step1" class="step-content active">
                        <h5 class="text-primario mb-3"><i class="bi bi-search"></i> Buscar Paciente</h5>
                        
                        <div class="input-group mb-3">
                            <input type="text" id="buscar_cedula" class="form-control form-control-custom" placeholder="Ingrese cédula..." pattern="[0-9]{10}" maxlength="10">
                            <button class="btn btn-primary-custom" type="button" id="btnBuscarPaciente">
                                <i class="bi bi-search"></i> Buscar
                            </button>
                        </div>
                        <div id="mensaje_busqueda" class="small mt-2"></div>
                        
                        <div id="info_paciente" class="mt-4 p-3 bg-primario-light rounded border border-primary border-opacity-25" style="display: none;">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-700 text-primario mb-0" id="paciente_nombre"></h6>
                                <span class="badge-estado badge-activo small">Encontrado</span>
                            </div>
                            <div class="small text-muted-custom mb-1"><i class="bi bi-person-vcard"></i> C.I: <span id="paciente_ci"></span></div>
                            <input type="hidden" id="id_paciente" value="">

                            <!-- Contenedor para mostrar la cita actual del paciente -->
                            <div id="cita_actual_container" class="mt-3">
                                <hr>
                                <h6 class="text-primario fw-600 mb-2">Cita a reagendar:</h6>
                                <div id="msg_cita_actual" class="small text-muted">Cargando cita...</div>
                                <div id="detalle_cita_actual" class="d-none bg-white p-2 border rounded small">
                                    <strong>Fecha:</strong> <span id="lbl_cita_fecha"></span><br>
                                    <strong>Hora:</strong> <span id="lbl_cita_hora"></span><br>
                                    <strong>Médico:</strong> <span id="lbl_cita_medico"></span>
                                    <button type="button" class="btn btn-sm btn-warning w-100 mt-2" id="btnContinuarPaso2">
                                        Reagendar esta Cita <i class="bi bi-arrow-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- PASO 2: Seleccionar Nueva Fecha -->
                    <div id="step2" class="step-content">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="text-primario m-0"><i class="bi bi-calendar2-range"></i> Nuevo Horario</h5>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnVolverPaso1">
                                <i class="bi bi-arrow-left"></i> Volver
                            </button>
                        </div>
                        
                        <form action="AdminController.php?action=reagendar_cita" method="POST" id="formReagendarCita">
                            <input type="hidden" id="re_id_cita" name="id_cita" value="">
                            <input type="hidden" id="hora_seleccionada" name="nueva_hora" value="">
                            <input type="hidden" id="id_medico" name="id_medico" value="">
                            
                            <div class="form-group-custom">
                                <label for="fecha">Nueva Fecha <span class="required">*</span></label>
                                <!-- min es seteado en validaciones.js -->
                                <input type="date" class="form-control form-control-custom" id="fecha" name="nueva_fecha" required disabled>
                            </div>
                            
                            <div class="alert alert-info py-2 small d-none" id="info_seleccione_hora">
                                <i class="bi bi-info-circle"></i> Seleccione una hora en el panel derecho.
                            </div>
                            
                            <button type="submit" class="btn btn-warning w-100 mt-2 text-dark fw-bold" id="btnGuardarCita" disabled>
                                <i class="bi bi-check2-circle"></i> Confirmar Reagendamiento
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
                        <p class="mt-3 text-muted-custom">Seleccione la nueva fecha para ver los horarios disponibles.</p>
                    </div>
                    
                    <div id="loading_disponibilidad" class="d-none text-center py-5">
                        <div class="spinner-custom"></div>
                        <p class="text-muted-custom mt-2">Consultando disponibilidad...</p>
                    </div>
                    
                    <div id="contenedor_disponibilidad" class="d-none">
                        <h6 class="fw-700 mb-3 text-center" id="texto_fecha_disponibilidad"></h6>
                        
                        <div class="row row-cols-2 row-cols-md-3 g-3" id="grid_horarios">
                            <!-- Se llena por AJAX -->
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function cargarCitaActualPaciente(idPaciente) {
        const msg = document.getElementById('msg_cita_actual');
        const detalle = document.getElementById('detalle_cita_actual');
        
        msg.textContent = 'Cargando cita...';
        msg.classList.remove('d-none');
        detalle.classList.add('d-none');

        fetch(`../controller/CitasController.php?action=cita_actual_paciente&id_paciente=${idPaciente}`)
            .then(res => res.json())
            .then(data => {
                if(data.exito) {
                    msg.classList.add('d-none');
                    document.getElementById('lbl_cita_fecha').textContent = data.cita.fecha;
                    document.getElementById('lbl_cita_hora').textContent = data.cita.hora;
                    document.getElementById('lbl_cita_medico').textContent = 'Dr. ' + data.cita.medico_nombre + ' ' + data.cita.medico_apellido;
                    
                    // Llenar campos ocultos
                    document.getElementById('re_id_cita').value = data.cita.id_cita;
                    document.getElementById('id_medico').value = data.cita.id_medico;

                    detalle.classList.remove('d-none');

                    // Habilitar fecha ya que tenemos el id_medico
                    document.getElementById('fecha').disabled = false;
                } else {
                    msg.textContent = data.mensaje;
                }
            })
            .catch(e => {
                msg.textContent = 'Error al cargar la cita actual.';
            });
    }
</script>


