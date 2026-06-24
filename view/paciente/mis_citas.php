<?php
// view/paciente/mis_citas.php
?>
<div class="fade-in-up">
    <div class="mb-4">
        <h2 class="fw-800 text-primario m-0">Mis Citas</h2>
        <p class="text-muted-custom">Listado completo de todas sus citas agendadas.</p>
    </div>

    <div class="card-custom">
        <div class="card-body-custom p-0">
            <?php if (empty($misCitas)): ?>
                <div class="empty-state">
                    <i class="bi bi-calendar-x"></i>
                    <h5>No tiene citas registradas</h5>
                    <p>No se encontraron citas pasadas ni futuras.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-custom table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Médico</th>
                                <th>Especialidad</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($misCitas as $cita): ?>
                                <tr>
                                    <td class="fw-600">
                                        <i class="bi bi-calendar me-1 text-muted"></i> 
                                        <?= date('d/m/Y', strtotime($cita['fecha'])) ?>
                                    </td>
                                    <td class="fw-700">
                                        <i class="bi bi-clock me-1 text-muted"></i>
                                        <?= date('h:i A', strtotime($cita['hora'])) ?>
                                    </td>
                                    <td>Dr. <?= $cita['medico_nombre'] . ' ' . $cita['medico_apellido'] ?></td>
                                    <td class="text-muted-custom"><?= $cita['medico_especialidad'] ?></td>
                                    <td>
                                        <?php 
                                        $clase = 'badge-secondary';
                                        if ($cita['estado'] === 'Confirmada') $clase = 'badge-confirmada';
                                        if ($cita['estado'] === 'Atendida') $clase = 'badge-atendida';
                                        if ($cita['estado'] === 'Cancelada') $clase = 'badge-cancelada';
                                        ?>
                                        <span class="badge-estado <?= $clase ?>"><?= $cita['estado'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($cita['estado'] === 'Confirmada'): ?>
                                            <div class="d-flex gap-2 justify-content-center">
                                                <button type="button" class="btn btn-sm btn-outline-info" onclick="imprimirTicketCita(<?= $cita['id_cita'] ?>)" title="Imprimir Recordatorio">
                                                    <i class="bi bi-ticket-detailed"></i> Ticket
                                                </button>
                                                <form action="PacienteController.php?action=cancelar_cita" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de que desea cancelar esta cita?');">
                                                    <input type="hidden" name="id_cita" value="<?= $cita['id_cita'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancelar Cita">
                                                        <i class="bi bi-x-circle"></i> Cancelar
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-sm btn-outline-warning btn-reagendar text-dark" 
                                                        data-id="<?= $cita['id_cita'] ?>"
                                                        data-medico="<?= $cita['id_medico'] ?>"
                                                        data-medico-nombre="Dr. <?= $cita['medico_nombre'] . ' ' . $cita['medico_apellido'] ?>"
                                                        title="Reagendar Cita">
                                                    <i class="bi bi-calendar-event"></i> Reagendar
                                                </button>
                                            </div>
                                        <?php elseif ($cita['estado'] === 'Cancelada'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-warning btn-reagendar" 
                                                    data-id="<?= $cita['id_cita'] ?>"
                                                    data-medico="<?= $cita['id_medico'] ?>"
                                                    data-medico-nombre="Dr. <?= $cita['medico_nombre'] . ' ' . $cita['medico_apellido'] ?>"
                                                    title="Reagendar Cita">
                                                <i class="bi bi-calendar-plus"></i> Reagendar
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Reagendar -->
<div class="modal fade" id="modalReagendar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primario"><i class="bi bi-calendar2-range"></i> Reagendar Cita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-light">
                <form action="PacienteController.php?action=reagendar_cita" method="POST" id="formReagendarCita">
                    <input type="hidden" id="re_id_cita" name="id_cita" value="">
                    <input type="hidden" id="hora_seleccionada" name="nueva_hora" value="">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group-custom">
                                <label for="id_medico">Médico <span class="required">*</span></label>
                                <select class="form-select form-control-custom" id="id_medico" name="id_medico" required>
                                    <?php foreach ($medicos as $medico): ?>
                                        <option value="<?= $medico['id_medico'] ?>">
                                            Dr. <?= $medico['nombre'] . ' ' . $medico['apellido'] ?> (<?= $medico['especialidad'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group-custom">
                                <label for="fecha">Nueva Fecha <span class="required">*</span></label>
                                <input type="date" class="form-control form-control-custom" id="fecha" name="nueva_fecha" required disabled>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded bg-white p-3">
                        <h6 class="fw-600 mb-3 text-center border-bottom pb-2">Seleccione una Hora</h6>
                        <div id="estado_disponibilidad" class="text-center py-4">
                            <p class="text-muted-custom mb-0">Seleccione la fecha para ver disponibilidad.</p>
                        </div>
                        <div id="loading_disponibilidad" class="d-none text-center py-4">
                            <div class="spinner-custom" style="width: 30px; height: 30px; border-width: 2px;"></div>
                        </div>
                        <div id="contenedor_disponibilidad" class="d-none">
                            <div class="row row-cols-2 row-cols-md-4 g-2" id="grid_horarios"></div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-3 mb-0 py-2 small d-none" id="info_seleccione_hora">
                        <i class="bi bi-info-circle"></i> Debe seleccionar una hora disponible.
                    </div>

                    <div class="mt-4 text-end">
                        <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn-primary-custom ms-2" id="btnGuardarCita" disabled>
                            <i class="bi bi-check2-circle"></i> Confirmar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // FIX: Extraer el modal al body para evitar conflicto de backdrop (Pantalla gris)
    const modalEl = document.getElementById('modalReagendar');
    if (modalEl) {
        document.body.appendChild(modalEl);
    }
    
    const modal = new bootstrap.Modal(modalEl);
    const btns = document.querySelectorAll('.btn-reagendar');
    
    btns.forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('re_id_cita').value = this.dataset.id;
            const selectMedico = document.getElementById('id_medico');
            selectMedico.value = this.dataset.medico;
            
            const inputFecha = document.getElementById('fecha');
            inputFecha.value = '';
            inputFecha.disabled = false;
            
            document.getElementById('hora_seleccionada').value = '';
            document.getElementById('btnGuardarCita').disabled = true;
            document.getElementById('contenedor_disponibilidad').classList.add('d-none');
            document.getElementById('estado_disponibilidad').classList.remove('d-none');
            
            modal.show();
        });
    });
});
</script>
