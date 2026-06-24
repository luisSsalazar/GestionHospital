/**
 * validaciones.js
 * Lógica para:
 * - Navegación con la tecla ENTER en formularios
 * - Validaciones en tiempo real (cédula, email, campos vacíos)
 */

document.addEventListener('DOMContentLoaded', () => {

    // ──────────────────────────────────────
    // 1. NAVEGACIÓN CON TECLA ENTER
    // ──────────────────────────────────────
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        // Obtener todos los inputs, selects y textareas del form que no estén hidden ni disabled
        const inputs = Array.from(form.querySelectorAll('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button[type="submit"]:not([disabled])'));
        
        inputs.forEach((input, index) => {
            input.addEventListener('keypress', function(e) {
                // Si la tecla es Enter
                if (e.key === 'Enter') {
                    // Si es un textarea, permitir salto de línea normal si se presiona Shift+Enter
                    if (this.tagName.toLowerCase() === 'textarea' && !e.shiftKey) {
                        e.preventDefault();
                        moverAlSiguiente(inputs, index);
                    } else if (this.tagName.toLowerCase() !== 'textarea') {
                        e.preventDefault(); // Prevenir el submit por defecto a menos que estemos listos
                        
                        const isLastInput = !inputs[index + 1] || inputs[index + 1].tagName.toLowerCase() === 'button';
                        if (this.tagName.toLowerCase() === 'button' || this.type === 'password' || isLastInput) {
                            // Si es el botón submit, password o el último campo, que haga submit
                            const submitBtn = form.querySelector('button[type="submit"]');
                            if (submitBtn) {
                                submitBtn.click();
                            } else {
                                form.submit();
                            }
                        } else {
                            moverAlSiguiente(inputs, index);
                        }
                    }
                }
            });
        });
    });

    function moverAlSiguiente(inputs, currentIndex) {
        const nextInput = inputs[currentIndex + 1];
        if (nextInput) {
            nextInput.focus();
            // Si es text o password, seleccionar el texto
            if (nextInput.type === 'text' || nextInput.type === 'password' || nextInput.tagName.toLowerCase() === 'textarea') {
                nextInput.select();
            }
        }
    }

    // ──────────────────────────────────────
    // 2. VALIDACIONES EN TIEMPO REAL
    // ──────────────────────────────────────
    
    // Validar cédula ecuatoriana (10 dígitos)
    const cedulaInputs = document.querySelectorAll('form:not(#loginForm) input[name="cedula"]');
    cedulaInputs.forEach(input => {
        input.addEventListener('input', function() {
            // Solo permitir números
            this.value = this.value.replace(/\D/g, '');
            
            // Limitar a 10 dígitos
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
            
            if (this.value.length > 0 && this.value.length < 10) {
                marcarInvalido(this, 'La cédula debe tener 10 dígitos.');
            } else if (this.value.length === 10) {
                // Validación básica de cédula ecuatoriana
                if (validarCedulaEcuatoriana(this.value)) {
                    marcarValido(this);
                } else {
                    marcarInvalido(this, 'La cédula ingresada no es válida.');
                }
            } else {
                limpiarValidacion(this);
            }
        });
    });

    // Validar email
    const emailInputs = document.querySelectorAll('input[type="email"], input[name="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value === '') {
                limpiarValidacion(this);
                return;
            }
            
            const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (regex.test(this.value)) {
                marcarValido(this);
            } else {
                marcarInvalido(this, 'Ingrese un correo electrónico válido.');
            }
        });
    });

    // Validar campos requeridos genéricos (excluyendo password)
    const requiredInputs = document.querySelectorAll('input[required]:not([type="password"]), select[required], textarea[required]');
    requiredInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value.trim() === '') {
                marcarInvalido(this, 'Este campo es obligatorio.');
            } else if (!this.classList.contains('is-invalid')) {
                marcarValido(this);
            }
        });
    });

    // Validar contraseñas (SOLO en formularios que no sean login)
    const passwordInputs = document.querySelectorAll('form:not(#loginForm) input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            if (this.value.length > 0 && this.value.length < 8) {
                marcarInvalido(this, 'La contraseña debe tener al menos 8 caracteres.');
            } else {
                limpiarValidacion(this);
            }
        });
        
        input.addEventListener('blur', function() {
            if (this.value.trim() === '') {
                if (this.required) {
                    marcarInvalido(this, 'La contraseña es obligatoria.');
                } else {
                    limpiarValidacion(this);
                }
            } else if (this.value.length < 8) {
                marcarInvalido(this, 'La contraseña debe tener al menos 8 caracteres.');
            } else {
                marcarValido(this);
            }
        });
    });

    // Toggle de visibilidad de contraseña
    const passwordToggleButtons = document.querySelectorAll('.password-toggle');
    passwordToggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetSelector = this.getAttribute('data-target');
            const input = document.querySelector(targetSelector);
            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                this.querySelector('i').classList.remove('bi-eye');
                this.querySelector('i').classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                this.querySelector('i').classList.remove('bi-eye-slash');
                this.querySelector('i').classList.add('bi-eye');
            }
        });
    });

    // Bloquear números y símbolos en Nombre y Apellido
    const textOnlyInputs = document.querySelectorAll('input[name="nombre"], input[name="apellido"]');
    textOnlyInputs.forEach(input => {
        input.addEventListener('input', function() {
            // Solo permitir letras y espacios
            this.value = this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g, '');
        });
    });

    // Bloquear letras y símbolos en Teléfono
    const phoneInputs = document.querySelectorAll('input[type="tel"], input[name="telefono"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function() {
            // Solo permitir números
            this.value = this.value.replace(/\D/g, '');
        });
    });

    // Control dinámico de Fecha y Hora del Sistema (Agendamiento)
    const dateInputs = document.querySelectorAll('input[type="date"]');
    if (dateInputs.length > 0) {
        // Formatear fecha actual a YYYY-MM-DD local
        const tzoffset = (new Date()).getTimezoneOffset() * 60000; //offset in milliseconds
        const localISOTime = (new Date(Date.now() - tzoffset)).toISOString().slice(0, 10);
        
        dateInputs.forEach(input => {
            input.setAttribute('min', localISOTime);
            
            // Bloquear escritura manual para evitar bypass de validaciones HTML5
            input.addEventListener('keydown', function(e) {
                e.preventDefault(); 
            });
        });
    }
});

// ──────────────────────────────────────
// UTILIDADES DE VALIDACIÓN
// ──────────────────────────────────────

function marcarInvalido(elemento, mensaje) {
    elemento.classList.add('is-invalid');
    elemento.classList.remove('is-valid');
    
    // Buscar o crear el contenedor de feedback
    let feedback = elemento.nextElementSibling;
    if (!feedback || !feedback.classList.contains('invalid-feedback-custom')) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback-custom';
        elemento.parentNode.insertBefore(feedback, elemento.nextSibling);
    }
    feedback.textContent = mensaje;
}

function marcarValido(elemento) {
    elemento.classList.remove('is-invalid');
    elemento.classList.add('is-valid');
}

function limpiarValidacion(elemento) {
    elemento.classList.remove('is-invalid');
    elemento.classList.remove('is-valid');
}

// Algoritmo módulo 10 para cédula ecuatoriana
function validarCedulaEcuatoriana(cedula) {
    if (cedula.length !== 10) return false;
    
    const digito_region = parseInt(cedula.substring(0, 2), 10);
    if (digito_region < 1 || digito_region > 24) return false;

    const ultimo_digito = parseInt(cedula.substring(9, 10), 10);
    let pares = 0;
    let impares = 0;
    let suma = 0;

    for (let i = 0; i < 9; i++) {
        let digito = parseInt(cedula.substring(i, i + 1), 10);
        if (i % 2 === 0) { // Posiciones impares (0, 2, 4...) porque el índice empieza en 0
            digito = digito * 2;
            if (digito > 9) digito -= 9;
            impares += digito;
        } else { // Posiciones pares (1, 3, 5...)
            pares += digito;
        }
    }

    suma = pares + impares;
    const modulo = suma % 10;
    const decena = (modulo === 0) ? 0 : (10 - modulo);

    return decena === ultimo_digito;
}

// ──────────────────────────────────────
// AJAX PARA CREAR USUARIO
// ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const formCrear = document.getElementById('formCrearUsuario');
    if (formCrear) {
        formCrear.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('../controller/Opciones.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert('Usuario registrado exitosamente');
                    formCrear.reset();
                    // Cerrar modal
                    const modalEl = document.getElementById('crearUsuarioModal');
                    // Usar bootstrap global variable
                    if (window.bootstrap) {
                        const modalInst = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                        modalInst.hide();
                    }
                    location.reload(); 
                } else {
                    const errorMsg = data.message || data.msg || 'Error desconocido';
                    alert('Error: ' + errorMsg);
                    console.error('Error del servidor:', errorMsg);
                }
            })
            .catch(error => {
                alert('Ocurrió un error crítico en la petición AJAX. Revisa la consola.');
                console.error('Fetch error:', error);
            });
        });
    }
});
