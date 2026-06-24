<?php
// view/admin/listar_usuarios.php
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-800 text-primario m-0">Directorio de Usuarios</h2>
            <p class="text-muted-custom">Gestione los médicos y pacientes registrados en el sistema.</p>
        </div>
        
        <div class="d-flex gap-2 align-items-center">
            <!-- BOTÓN NUEVO -->
            <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#crearUsuarioModal">
                <i class="bi bi-person-plus"></i> Agregar Nuevo Usuario
            </button>

            <form action="AdminController.php" method="GET" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="action" value="listar_usuarios">
                <label for="filtro_rol" class="fw-600 mb-0">Filtrar por:</label>
                <select name="filtro_rol" id="filtro_rol" class="form-select form-control-custom py-1 w-auto" onchange="this.form.submit()">
                    <option value="">Todos los Roles</option>
                    <option value="Medico" <?= ($filtroRol == 'Medico') ? 'selected' : '' ?>>Médicos</option>
                    <option value="Paciente" <?= ($filtroRol == 'Paciente') ? 'selected' : '' ?>>Pacientes</option>
                    <option value="Administrador" <?= ($filtroRol == 'Administrador') ? 'selected' : '' ?>>Administradores</option>
                </select>
            </form>
        </div>
    </div>

    <div class="card-custom">
        <div class="card-body-custom p-0">
            <?php if (empty($usuarios)): ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <h5>No se encontraron usuarios</h5>
                    <p>No hay registros que coincidan con los criterios de búsqueda.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Cédula</th>
                                <th>Usuario</th>
                                <th>Rol / Especialidad</th>
                                <th>Contacto</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td class="fw-600"><?= $u['cedula'] ?></td>
                                    <td>
                                        <div class="fw-700"><?= $u['nombre'] . ' ' . $u['apellido'] ?></div>
                                        <div class="small text-muted-custom">Reg: <?= date('d/m/Y', strtotime($u['fecha_registro'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-600 <?= $u['rol'] == 'Medico' ? 'text-primario' : ($u['rol'] == 'Administrador' ? 'text-danger' : 'text-info') ?>">
                                            <?= $u['rol'] ?>
                                        </div>
                                        <?php if (!empty($u['especialidad'])): ?>
                                            <div class="small text-muted-custom"><?= $u['especialidad'] ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small"><i class="bi bi-envelope me-1"></i> <?= $u['email'] ?: 'N/A' ?></div>
                                        <div class="small"><i class="bi bi-telephone me-1"></i> <?= $u['telefono'] ?: 'N/A' ?></div>
                                    </td>
                                    <td>
                                        <?php if ($u['estado'] == 1): ?>
                                            <span class="badge-estado badge-activo">Activo</span>
                                        <?php else: ?>
                                            <span class="badge-estado badge-inactivo">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (in_array($u['rol'], ['Medico', 'Paciente'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary tooltip-custom me-1 btn-editar-usuario"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editarUsuarioModal"
                                                data-id="<?= $u['id_usuario'] ?>"
                                                data-role="<?= $u['rol'] ?>"
                                                data-cedula="<?= htmlspecialchars($u['cedula'], ENT_QUOTES) ?>"
                                                data-nombre="<?= htmlspecialchars($u['nombre'], ENT_QUOTES) ?>"
                                                data-apellido="<?= htmlspecialchars($u['apellido'], ENT_QUOTES) ?>"
                                                data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                                                data-telefono="<?= htmlspecialchars($u['telefono'], ENT_QUOTES) ?>"
                                                data-id-paciente="<?= htmlspecialchars($u['id_paciente'] ?? '', ENT_QUOTES) ?>"
                                                data-id-medico="<?= htmlspecialchars($u['id_medico'] ?? '', ENT_QUOTES) ?>"
                                                data-tooltip="Editar Usuario">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($u['id_usuario'] != $_SESSION['id_usuario']): // No puede desactivarse a sí mismo ?>
                                            <form action="AdminController.php?action=listar_usuarios<?= $filtroRol ? '&filtro_rol='.$filtroRol : '' ?>" method="POST" class="d-inline form-confirm" data-confirm-msg="¿Está seguro de cambiar el estado de este usuario?" data-confirm-type="<?= $u['estado'] == 1 ? 'danger' : 'success' ?>">
                                                <input type="hidden" name="id_usuario" value="<?= $u['id_usuario'] ?>">
                                                <input type="hidden" name="nuevo_estado" value="<?= $u['estado'] == 1 ? 0 : 1 ?>">
                                                <input type="hidden" name="cambiar_estado" value="1">
                                                
                                                <?php if ($u['estado'] == 1): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger tooltip-custom" data-tooltip="Desactivar Usuario">
                                                        <i class="bi bi-person-x"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success tooltip-custom" data-tooltip="Activar Usuario">
                                                        <i class="bi bi-person-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">Tú</span>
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

<!-- Modal Crear Usuario -->
<div class="modal fade" id="crearUsuarioModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primario text-white">
                <h5 class="modal-title">Agregar Nuevo Usuario</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCrearUsuario">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="insertar_usuario">
                    <input type="hidden" name="origen" value="modal">
                    
                    <div class="mb-3 form-group-custom">
                        <label for="rol">Rol <span class="required">*</span></label>
                        <select name="rol" id="rol" class="form-select form-control-custom" required onchange="document.getElementById('div-especialidad').style.display = this.value === 'Medico' ? 'block' : 'none'">
                            <option value="">Seleccione...</option>
                            <option value="Paciente">Paciente</option>
                            <option value="Medico">Médico</option>
                        </select>
                        <small class="text-muted">Nota: El rol Administrador no ingresa diagnósticos (exclusivo de Médicos).</small>
                    </div>

                    <div class="mb-3 form-group-custom" id="div-especialidad" style="display:none;">
                        <label>Especialidad</label>
                        <select name="especialidad" class="form-select form-control-custom" id="especialidad">
                            <option value="" selected disabled>Seleccione una especialidad</option>
                            <option value="Medicina General">Medicina General</option>
                            <option value="Cardiología">Cardiología</option>
                            <option value="Pediatría">Pediatría</option>
                            <option value="Ginecología">Ginecología</option>
                            <option value="Traumatología">Traumatología</option>
                            <option value="Neurología">Neurología</option>
                        </select>
                    </div>

                    <div class="mb-3 form-group-custom">
                        <label>Cédula <span class="required">*</span></label>
                        <input type="text" name="cedula" class="form-control form-control-custom" required pattern="[0-9]{10}" maxlength="10" placeholder="Ej: 1712345678">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Nombre <span class="required">*</span></label>
                            <input type="text" name="nombre" class="form-control form-control-custom" required pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+" minlength="3" maxlength="50" placeholder="Ej: Juan Carlos">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Apellido <span class="required">*</span></label>
                            <input type="text" name="apellido" class="form-control form-control-custom" required pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+" minlength="3" maxlength="50" placeholder="Ej: Pérez Gómez">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3 form-group-custom" id="div-telefono">
                            <label>Teléfono</label>
                            <input type="tel" id="crear_telefono" name="telefono" class="form-control form-control-custom" pattern="[0-9]+" maxlength="15" minlength="7" placeholder="Ej: 0991234567">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Correo Electrónico</label>
                            <input type="email" name="correo" class="form-control form-control-custom">
                        </div>
                    </div>
                    
                    <div class="mb-3 form-group-custom">
                        <label>Contraseña <span class="required">*</span></label>
                        <div class="input-group">
                            <input type="password" id="crear_contrasena" name="contrasena" class="form-control form-control-custom" minlength="8" maxlength="20" required>
                            <button type="button" class="btn btn-outline-secondary password-toggle" data-target="#crear_contrasena" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <small class="text-muted d-block mt-1">Debe tener al menos 8 caracteres.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-primary-custom">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Usuario -->
<div class="modal fade" id="editarUsuarioModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primario text-white">
                <h5 class="modal-title">Editar Usuario</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="AdminController.php?action=actualizar_usuario" method="POST" id="formEditarUsuario">
                <div class="modal-body">
                    <input type="hidden" name="id_usuario" id="edit_id_usuario">
                    <input type="hidden" name="rol" id="edit_rol">
                    <input type="hidden" name="id_paciente" id="edit_id_paciente">
                    <input type="hidden" name="id_medico" id="edit_id_medico">

                    <div class="mb-3 form-group-custom">
                        <label for="edit_cedula">Cédula</label>
                        <input type="text" class="form-control form-control-custom" id="edit_cedula" name="cedula" readonly disabled>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_nombre">Nombre</label>
                            <input type="text" class="form-control form-control-custom" id="edit_nombre" name="nombre" required minlength="3" maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_apellido">Apellido</label>
                            <input type="text" class="form-control form-control-custom" id="edit_apellido" name="apellido" required minlength="3" maxlength="50">
                        </div>
                    </div>

                    <div class="mb-3 form-group-custom">
                        <label for="edit_email">Correo Electrónico</label>
                        <input type="email" class="form-control form-control-custom" id="edit_email" name="email">
                    </div>

                    <div class="mb-3 form-group-custom" id="div-edit-telefono">
                        <label for="edit_telefono">Teléfono</label>
                        <input type="tel" class="form-control form-control-custom" id="edit_telefono" name="telefono" pattern="[0-9]{10}" minlength="10" maxlength="10" placeholder="Ej: 0991234567">
                        <small class="text-muted d-block mt-1">Debe contener exactamente 10 dígitos si se ingresa.</small>
                    </div>

                    <div class="mb-3 form-group-custom">
                        <label for="edit_contrasena">Contraseña</label>
                        <div class="input-group">
                            <input type="password" class="form-control form-control-custom" id="edit_contrasena" name="contrasena" minlength="8" maxlength="20" placeholder="Dejar vacío para no cambiar">
                            <button type="button" class="btn btn-outline-secondary password-toggle" data-target="#edit_contrasena" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <small class="text-muted d-block mt-1">Dejar vacío para conservar la contraseña actual.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-primary-custom">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const crearModal = document.getElementById('crearUsuarioModal');
        const editarModal = document.getElementById('editarUsuarioModal');

        if (crearModal && crearModal.parentElement !== document.body) {
            document.body.appendChild(crearModal);
        }

        if (editarModal && editarModal.parentElement !== document.body) {
            document.body.appendChild(editarModal);
        }

        const crearRolSelect = document.querySelector('#crearUsuarioModal #rol');
        const divTelefonoCrear = document.getElementById('div-telefono');
        const inputTelefonoCrear = document.getElementById('crear_telefono');
        const divEspecialidadCrear = document.getElementById('div-especialidad');
        const selectEspecialidadCrear = document.getElementById('especialidad');

        function actualizarCamposCrear(rol) {
            if (rol === 'Medico') {
                divEspecialidadCrear.style.display = 'block';
                selectEspecialidadCrear.required = true;
                divTelefonoCrear.style.display = 'none';
                inputTelefonoCrear.value = '';
                inputTelefonoCrear.disabled = true;
            } else {
                divEspecialidadCrear.style.display = 'none';
                selectEspecialidadCrear.required = false;
                selectEspecialidadCrear.value = '';
                divTelefonoCrear.style.display = 'block';
                inputTelefonoCrear.disabled = false;
            }
        }

        if (crearRolSelect) {
            crearRolSelect.addEventListener('change', function () {
                actualizarCamposCrear(this.value);
            });
        }

        if (editarModal) {
            editarModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                if (!button) {
                    return;
                }

                const id = button.getAttribute('data-id');
                const rol = button.getAttribute('data-role');
                const cedula = button.getAttribute('data-cedula');
                const nombre = button.getAttribute('data-nombre');
                const apellido = button.getAttribute('data-apellido');
                const email = button.getAttribute('data-email');
                const telefono = button.getAttribute('data-telefono');
                const idPaciente = button.getAttribute('data-id-paciente');
                const idMedico = button.getAttribute('data-id-medico');
                const divEditTelefono = document.getElementById('div-edit-telefono');
                const editTelefono = document.getElementById('edit_telefono');

                document.getElementById('edit_id_usuario').value = id;
                document.getElementById('edit_rol').value = rol;
                document.getElementById('edit_id_paciente').value = idPaciente;
                document.getElementById('edit_id_medico').value = idMedico;
                document.getElementById('edit_cedula').value = cedula;
                document.getElementById('edit_nombre').value = nombre;
                document.getElementById('edit_apellido').value = apellido;
                document.getElementById('edit_email').value = email;
                document.getElementById('edit_contrasena').value = '';

                if (rol === 'Medico') {
                    divEditTelefono.style.display = 'none';
                    editTelefono.value = '';
                    editTelefono.disabled = true;
                } else {
                    divEditTelefono.style.display = 'block';
                    editTelefono.disabled = false;
                    editTelefono.value = telefono || '';
                }
            });
        }
    });
</script>
