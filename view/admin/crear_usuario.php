<?php
// view/admin/crear_usuario.php
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-800 text-primario m-0">Crear Usuario</h2>
            <p class="text-muted-custom">Agregue un nuevo Paciente o Médico al sistema.</p>
        </div>
        <a href="AdminController.php?action=listar_usuarios" class="btn-secondary-custom">
            <i class="bi bi-list-ul"></i> Ver Lista
        </a>
    </div>

    <div class="card-custom">
        <div class="card-body-custom">
            <form action="AdminController.php?action=crear_usuario" method="POST" id="formCrearUsuario" class="form-confirm" data-confirm-msg="¿Está seguro de registrar este usuario?">
                
                <h5 class="text-primario mb-4 border-bottom pb-2">Datos Personales</h5>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group-custom">
                            <label for="cedula">Cédula <span class="required">*</span></label>
                            <input type="text" class="form-control form-control-custom" id="cedula" name="cedula" required pattern="[0-9]{10}" maxlength="10" placeholder="Ej: 1712345678">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group-custom">
                            <label for="rol">Rol del Usuario <span class="required">*</span></label>
                            <select class="form-control form-control-custom" id="rol" name="rol" required onchange="toggleEspecialidad()">
                                <option value="">Seleccione un rol...</option>
                                <option value="Paciente">Paciente</option>
                                <option value="Medico">Médico</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group-custom">
                            <label for="nombre">Nombre <span class="required">*</span></label>
                            <input type="text" class="form-control form-control-custom" id="nombre" name="nombre" required pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+" minlength="3" maxlength="50" placeholder="Ej: Juan Carlos">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group-custom">
                            <label for="apellido">Apellido <span class="required">*</span></label>
                            <input type="text" class="form-control form-control-custom" id="apellido" name="apellido" required pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+" minlength="3" maxlength="50" placeholder="Ej: Pérez Gómez">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group-custom">
                            <label for="email">Correo Electrónico</label>
                            <input type="email" class="form-control form-control-custom" id="email" name="email">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group-custom" id="div_telefono">
                            <label for="telefono">Teléfono</label>
                            <input type="tel" class="form-control form-control-custom" id="telefono" name="telefono" pattern="[0-9]{10}" minlength="10" maxlength="10" placeholder="Ej: 0991234567" title="El teléfono debe contener exactamente 10 dígitos numéricos">
                            <small class="text-muted d-block mt-1">Debe contener exactamente 10 dígitos.</small>
                        </div>
                    </div>
                </div>

                <div class="form-group-custom">
                    <label for="direccion">Dirección</label>
                    <input type="text" class="form-control form-control-custom" id="direccion" name="direccion">
                </div>

                <div class="form-group-custom" id="div_especialidad" style="display: none;">
                    <label for="especialidad">Especialidad <span class="required">*</span></label>
                    <select class="form-select form-control-custom" id="especialidad" name="especialidad">
                        <option value="" selected disabled>Seleccione una especialidad</option>
                        <option value="Medicina General">Medicina General</option>
                        <option value="Cardiología">Cardiología</option>
                        <option value="Pediatría">Pediatría</option>
                        <option value="Ginecología">Ginecología</option>
                        <option value="Traumatología">Traumatología</option>
                        <option value="Neurología">Neurología</option>
                        <option value="Dermatología">Dermatología</option>
                    </select>
                    <small class="text-muted">Obligatorio solo para médicos.</small>
                </div>

                <h5 class="text-primario mt-5 mb-4 border-bottom pb-2">Datos de Acceso</h5>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group-custom">
                            <label for="contrasena">Contraseña Temporal <span class="required">*</span></label>
                            <input type="password" class="form-control form-control-custom" id="contrasena" name="contrasena"
                                   minlength="8" maxlength="20" required
                                   pattern="^(?=.*[a-zA-Z])(?=.*[0-9]).{8,20}$"
                                   title="La contraseña debe tener entre 8 y 20 caracteres, e incluir al menos una letra y un número.">
                            <small class="text-muted d-block mt-1">Debe tener entre 8 y 20 caracteres, al menos una letra y un número.</small>
                            <div id="password-feedback" class="mt-2" style="display:none;">
                                <small id="req-length" class="d-block">❌ Mínimo 8 caracteres</small>
                                <small id="req-letra"  class="d-block">❌ Al menos una letra</small>
                                <small id="req-numero" class="d-block">❌ Al menos un número</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-3 mt-4">
                    <button type="submit" class="btn-primary-custom">
                        <i class="bi bi-save"></i> Guardar Usuario
                    </button>
                    <button type="reset" class="btn-secondary-custom">
                        <i class="bi bi-eraser"></i> Limpiar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleEspecialidad() {
        const rol = document.getElementById('rol').value;
        const divEspecialidad = document.getElementById('div_especialidad');
        const inputEspecialidad = document.getElementById('especialidad');
        const divTelefono = document.getElementById('div_telefono');
        const inputTelefono = document.getElementById('telefono');
        
        if (rol === 'Medico') {
            divEspecialidad.style.display = 'block';
            inputEspecialidad.required = true;
            divTelefono.style.display = 'none';
            inputTelefono.value = '';
            inputTelefono.disabled = true;
        } else {
            divEspecialidad.style.display = 'none';
            inputEspecialidad.required = false;
            inputEspecialidad.value = '';
            inputEspecialidad.classList.remove('is-invalid');
            divTelefono.style.display = 'block';
            inputTelefono.disabled = false;
        }
    }

    // ── Validación en tiempo real del campo Teléfono ──
    document.getElementById('telefono').addEventListener('input', function () {
        const val = this.value.replace(/\D/g, '');
        this.value = val.slice(0, 10); // solo dígitos, máximo 10
    });

    // ── Validación en tiempo real del campo Contraseña ──
    const inputPass = document.getElementById('contrasena');
    const feedback  = document.getElementById('password-feedback');
    const reqLength = document.getElementById('req-length');
    const reqLetra  = document.getElementById('req-letra');
    const reqNumero = document.getElementById('req-numero');

    inputPass.addEventListener('focus', function () {
        feedback.style.display = 'block';
    });

    inputPass.addEventListener('input', function () {
        const val = this.value;
        const okLength = val.length >= 8 && val.length <= 20;
        const okLetra  = /[a-zA-Z]/.test(val);
        const okNumero = /[0-9]/.test(val);

        reqLength.textContent = (okLength ? '✅' : '❌') + ' Mínimo 8 caracteres';
        reqLength.style.color = okLength ? '#28a745' : '#dc3545';

        reqLetra.textContent  = (okLetra  ? '✅' : '❌') + ' Al menos una letra';
        reqLetra.style.color  = okLetra  ? '#28a745' : '#dc3545';

        reqNumero.textContent = (okNumero ? '✅' : '❌') + ' Al menos un número';
        reqNumero.style.color = okNumero ? '#28a745' : '#dc3545';
    });

    // ── Bloquear envío del formulario si la contraseña no cumple requisitos ──
    document.getElementById('formCrearUsuario').addEventListener('submit', function (e) {
        const val     = inputPass.value;
        const okLength = val.length >= 8 && val.length <= 20;
        const okLetra  = /[a-zA-Z]/.test(val);
        const okNumero = /[0-9]/.test(val);

        if (!okLength || !okLetra || !okNumero) {
            e.preventDefault();
            e.stopImmediatePropagation();
            feedback.style.display = 'block';
            inputPass.focus();
            // Forzar actualización visual
            inputPass.dispatchEvent(new Event('input'));
            return false;
        }

        // Validar teléfono: si se llenó, debe tener 10 dígitos
        const telVal = document.getElementById('telefono').value;
        if (telVal.length > 0 && telVal.length !== 10) {
            e.preventDefault();
            e.stopImmediatePropagation();
            document.getElementById('telefono').focus();
            return false;
        }
    }, true); // captura en fase de captura para ejecutarse ANTES del listener de confirmación
</script>
