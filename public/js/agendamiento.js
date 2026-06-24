/**
 * agendamiento.js
 * Lógica AJAX unificada para la consulta de disponibilidad y selección de hora.
 * Utilizada en: Admin (agendar/reagendar), Médico (seguimiento/reagendar), Paciente (agendar)
 */

document.addEventListener('DOMContentLoaded', () => {

    const formAgendar     = document.getElementById('formAgendarCita') || document.getElementById('formAgendarSeguimiento') || document.getElementById('formAgendarPaciente') || document.getElementById('formReagendarCita');
    const selectMedico    = document.getElementById('id_medico');
    const inputFecha      = document.getElementById('fecha');
    const gridHorarios    = document.getElementById('grid_horarios');
    const infoHora        = document.getElementById('info_seleccione_hora');
    const btnGuardar      = document.getElementById('btnGuardarCita');
    const inputHoraSel    = document.getElementById('hora_seleccionada');
    
    // Contenedores de estado UI
    const stateInitial    = document.getElementById('estado_disponibilidad');
    const stateLoading    = document.getElementById('loading_disponibilidad');
    const stateGrid       = document.getElementById('contenedor_disponibilidad');
    const txtFechaHeader  = document.getElementById('texto_fecha_disponibilidad');

    // Botón buscar paciente (Solo Admin - Paso 1)
    const btnBuscarPaciente = document.getElementById('btnBuscarPaciente');
    const inputBuscarCedula = document.getElementById('buscar_cedula');
    
    // Si existe el buscador de paciente (Admin)
    if (btnBuscarPaciente && inputBuscarCedula) {
        btnBuscarPaciente.addEventListener('click', buscarPacienteAjax);
        inputBuscarCedula.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                buscarPacienteAjax();
            }
        });
        
        // Botones de pasos (Admin)
        const btnContinuarPaso2 = document.getElementById('btnContinuarPaso2');
        const btnVolverPaso1    = document.getElementById('btnVolverPaso1');
        
        if (btnContinuarPaso2) {
            btnContinuarPaso2.addEventListener('click', () => {
                document.getElementById('step1').classList.remove('active');
                document.getElementById('step2').classList.add('active');
            });
        }
        
        if (btnVolverPaso1) {
            btnVolverPaso1.addEventListener('click', () => {
                document.getElementById('step2').classList.remove('active');
                document.getElementById('step1').classList.add('active');
            });
        }
    }

    // Eventos para desencadenar la búsqueda de horarios
    if (selectMedico) {
        selectMedico.addEventListener('change', () => {
            // Habilitar fecha si se seleccionó médico, y disparar búsqueda si ya hay fecha
            if (selectMedico.value !== '') {
                inputFecha.disabled = false;
                if (inputFecha.value !== '') {
                    consultarDisponibilidad();
                }
            } else {
                inputFecha.disabled = true;
                resetDisponibilidad();
            }
        });
    }

    if (inputFecha) {
        inputFecha.addEventListener('change', consultarDisponibilidad);
    }

    // ──────────────────────────────────────
    // FUNCIONES PRINCIPALES
    // ──────────────────────────────────────

    // AJAX para buscar disponibilidad
    function consultarDisponibilidad() {
        // En algunos casos el id_medico puede estar en un input hidden (ej. médico agendando seguimiento)
        const valMedico = selectMedico ? selectMedico.value : document.getElementById('id_medico').value;
        const valFecha = inputFecha.value;

        if (!valMedico || !valFecha) {
            resetDisponibilidad();
            return;
        }

        // Mostrar loading
        stateInitial.classList.add('d-none');
        stateGrid.classList.add('d-none');
        stateLoading.classList.remove('d-none');
        infoHora.classList.remove('d-none');
        
        btnGuardar.disabled = true;
        inputHoraSel.value = '';

        // Formatear fecha para el encabezado (ej. Jueves, 21 de Octubre)
        const dateObj = new Date(valFecha + 'T00:00:00'); // Evitar timezone offset
        const opciones = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        let textoFechaFormat = dateObj.toLocaleDateString('es-ES', opciones);
        textoFechaFormat = textoFechaFormat.charAt(0).toUpperCase() + textoFechaFormat.slice(1);
        
        if (txtFechaHeader) txtFechaHeader.textContent = 'Horarios para el ' + textoFechaFormat;

        // Fetch API
        // Usamos CitasController para el endpoint, la ruta relativa asume que estamos en una subcarpeta
        fetch(`../controller/CitasController.php?action=disponibilidad&id_medico=${valMedico}&fecha=${valFecha}`)
            .then(response => response.json())
            .then(data => {
                stateLoading.classList.add('d-none');
                
                if (data.error) {
                    alert('Error: ' + data.error);
                    resetDisponibilidad();
                    return;
                }

                renderGridHorarios(data.disponibilidad);
                stateGrid.classList.remove('d-none');
            })
            .catch(error => {
                console.error('Error fetching availability:', error);
                alert('Ocurrió un error al consultar la disponibilidad.');
                resetDisponibilidad();
            });
    }

    // Renderizar los botones en el Grid
    function renderGridHorarios(disponibilidad) {
        gridHorarios.innerHTML = '';
        
        if (disponibilidad.length === 0) {
            gridHorarios.innerHTML = '<div class="col-12 text-center text-muted">No hay horarios definidos.</div>';
            return;
        }

        const tzoffset = (new Date()).getTimezoneOffset() * 60000;
        const nowLocal = new Date(Date.now() - tzoffset);
        const hoyStr = nowLocal.toISOString().slice(0, 10);
        const isHoy = (inputFecha && inputFecha.value === hoyStr);
        const horaActual = nowLocal.toISOString().slice(11, 16); // HH:MM

        disponibilidad.forEach(item => {
            const col = document.createElement('div');
            col.className = 'col mb-2';
            
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-horario w-100 p-2 shadow-sm d-flex flex-column align-items-center justify-content-center';
            
            // Extraer hora formateada
            const horaSplit = item.hora.split(':');
            let h = parseInt(horaSplit[0]);
            let ampm = h >= 12 ? 'PM' : 'AM';
            h = h % 12;
            h = h ? h : 12;
            const horaVisual = `${h}:${horaSplit[1]} ${ampm}`;

            btn.innerHTML = `<span class="fw-700 fs-5">${horaVisual}</span>`;
            
const ocupada = item.disponible === false;
        const pasada = (isHoy && item.hora.slice(0, 5) <= horaActual);

            if (ocupada) {
                btn.classList.add('btn-ocupado', 'bg-danger', 'text-white', 'border-danger');
                btn.disabled = true; // Imposible de seleccionar
                btn.title = 'Horario reservado';
                btn.innerHTML += `<small class="fw-bold d-block">Ocupada</small>`;
            } else if (pasada) {
                btn.classList.add('btn-ocupado', 'bg-secondary', 'text-white', 'border-secondary', 'opacity-50');
                btn.disabled = true; // Imposible de seleccionar
                btn.title = 'Horario pasado';
                btn.innerHTML += `<small class="d-block">No disponible</small>`;
            } else {
                // Libre
                btn.classList.add('btn-libre');
                btn.style.backgroundColor = 'var(--color-exito, #198754)';
                btn.style.borderColor = 'var(--color-exito, #198754)';
                btn.style.color = '#fff';
                btn.dataset.hora = item.hora;
                btn.innerHTML += `<small class="d-block">Libre</small>`;
                
                btn.addEventListener('click', function() {
                    seleccionarHora(this);
                });
            }
            
            col.appendChild(btn);
            gridHorarios.appendChild(col);
        });
    }

    function seleccionarHora(btnElement) {
        // Remover seleccionado de todos
        const allBtns = gridHorarios.querySelectorAll('.btn-horario');
        allBtns.forEach(b => {
            b.classList.remove('seleccionado');
            b.style.backgroundColor = '';
            b.style.color = '';
        });
        
        // Agregar seleccionado al actual
        btnElement.classList.add('seleccionado');
        btnElement.style.backgroundColor = 'var(--color-primario)';
        btnElement.style.color = '#ffffff';
        
        // Guardar valor en hidden
        inputHoraSel.value = btnElement.dataset.hora;
        
        // Ocultar aviso, habilitar botón
        infoHora.classList.add('d-none');
        btnGuardar.disabled = false;
        
        // Actualizar etiqueta span para el usuario
        let feedbackTexto = document.getElementById('feedback_hora_seleccionada');
        if(!feedbackTexto) {
            // Si el span no existe, crearlo dinámicamente arriba de las horas
            const contenedor = gridHorarios.parentElement;
            feedbackTexto = document.createElement('div');
            feedbackTexto.id = 'feedback_hora_seleccionada';
            feedbackTexto.className = 'alert alert-success py-2 mt-3 fw-bold text-center';
            contenedor.appendChild(feedbackTexto);
        }
        const horaVisual = btnElement.textContent.trim();
        feedbackTexto.innerHTML = `<i class="bi bi-check-circle"></i> Hora seleccionada: ${horaVisual}`;
    }

    function resetDisponibilidad() {
        stateInitial.classList.remove('d-none');
        stateLoading.classList.add('d-none');
        stateGrid.classList.add('d-none');
        infoHora.classList.add('d-none');
        btnGuardar.disabled = true;
        inputHoraSel.value = '';
    }

    // AJAX para buscar paciente por cédula (Admin paso 1)
    function buscarPacienteAjax() {
        const cedula = inputBuscarCedula.value.trim();
        const msgContainer = document.getElementById('mensaje_busqueda');
        const infoPaciente = document.getElementById('info_paciente');
        const hiddenIdPaciente = document.getElementById('id_paciente');
        
        if (cedula.length !== 10) {
            msgContainer.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-circle"></i> Ingrese 10 dígitos.</span>';
            infoPaciente.style.display = 'none';
            return;
        }

        msgContainer.innerHTML = '<span class="text-info"><i class="bi bi-arrow-repeat spin"></i> Buscando...</span>';
        
        fetch(`../controller/CitasController.php?action=buscar_paciente&cedula=${cedula}`)
            .then(response => response.text())
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.exito) {
                        msgContainer.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> Paciente encontrado.</span>';
                        
                        const elNombre = document.getElementById('paciente_nombre');
                        const elCi = document.getElementById('paciente_ci');
                        const elEmail = document.getElementById('paciente_email');
                        
                        if (elNombre) elNombre.textContent = data.paciente.nombre + ' ' + data.paciente.apellido;
                        if (elCi) elCi.textContent = data.paciente.cedula;
                        if (elEmail) elEmail.textContent = data.paciente.email || 'Sin correo';
                        
                        if(hiddenIdPaciente) hiddenIdPaciente.value = data.paciente.id;
                        
                        infoPaciente.style.display = 'block';

                        // Si estamos reagendando (Admin), cargar la cita actual
                        const reCitaActual = document.getElementById('cita_actual_container');
                        if (reCitaActual) {
                            cargarCitaActualPaciente(data.paciente.id);
                        }
                    } else {
                        msgContainer.innerHTML = `<span class="text-danger"><i class="bi bi-x-circle"></i> ${data.mensaje || data.error}</span>`;
                        infoPaciente.style.display = 'none';
                        if(hiddenIdPaciente) hiddenIdPaciente.value = '';
                    }
                } catch (e) {
                    console.error('Error parseando JSON:', e);
                    console.error('Respuesta cruda del servidor:', text);
                    msgContainer.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle"></i> Error en la respuesta del servidor. Revisar consola.</span>';
                    infoPaciente.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Error de red:', error);
                msgContainer.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle"></i> Error de conexión.</span>';
            });
    }

    // Validación anti-bypass al hacer submit
    if (formAgendar) {
        formAgendar.addEventListener('submit', function(e) {
            const tzoffset = (new Date()).getTimezoneOffset() * 60000;
            const nowLocal = new Date(Date.now() - tzoffset);
            const hoyStr = nowLocal.toISOString().slice(0, 10);
            const isHoy = (inputFecha && inputFecha.value === hoyStr);
            const horaActual = nowLocal.toISOString().slice(11, 16);

            if (isHoy && inputHoraSel && inputHoraSel.value) {
                if (inputHoraSel.value.slice(0, 5) <= horaActual) {
                    e.preventDefault();
                    
                    let feedbackTexto = document.getElementById('feedback_hora_seleccionada');
                    if(feedbackTexto) {
                        feedbackTexto.className = 'alert alert-danger py-2 mt-3 fw-bold text-center';
                        feedbackTexto.innerHTML = `<i class="bi bi-exclamation-triangle"></i> Intento de bypass detectado: La hora seleccionada ya ha pasado.`;
                    } else {
                        alert("Error: La hora seleccionada ya ha pasado.");
                    }
                    // Reset
                    btnGuardar.disabled = true;
                    inputHoraSel.value = '';
                }
            }
        });
    }

});
