/**
 * app.js
 * Lógica general de la interfaz de usuario:
 * - Toggle de la sidebar en móviles
 * - Modales de confirmación personalizados (tipo SweetAlert)
 * - Logout seguro
 */

document.addEventListener('DOMContentLoaded', () => {

    // ── 1. Toggle Sidebar en móviles ──
    const btnToggle = document.getElementById('btnToggleSidebar');
    const sidebar = document.getElementById('sidebar');

    if (btnToggle && sidebar) {
        btnToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    }

    // Cerrar sidebar si se hace clic fuera en móvil
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 992) {
            if (sidebar && sidebar.classList.contains('show')) {
                if (!sidebar.contains(e.target) && !btnToggle.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            }
        }
    });

    // ── 2. Desaparecer alertas automáticamente ──
    const alertas = document.querySelectorAll('.alert-custom');
    if (alertas.length > 0) {
        setTimeout(() => {
            alertas.forEach(alerta => {
                alerta.style.opacity = '0';
                alerta.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alerta.remove(), 500);
            });
        }, 5000); // 5 segundos
    }
});

// ── 3. Sistema de Confirmación Personalizado ──

let confirmCallback = null;

function mostrarConfirmacion(titulo, mensaje, tipo = 'warning', callback) {
    const overlay = document.getElementById('confirmOverlay');
    const titleEl = document.getElementById('confirmTitle');
    const msgEl = document.getElementById('confirmMessage');
    const iconContainer = document.getElementById('confirmIcon');
    const btnAccept = document.getElementById('btnConfirmAccept');

    // Configurar textos
    titleEl.textContent = titulo;
    msgEl.textContent = mensaje;

    // Configurar icono y color según tipo
    iconContainer.className = 'confirm-icon ' + tipo;
    btnAccept.className = ''; // reset

    if (tipo === 'warning') {
        iconContainer.innerHTML = '<i class="bi bi-exclamation-triangle"></i>';
        btnAccept.className = 'btn-warning-custom text-white';
    } else if (tipo === 'danger') {
        iconContainer.innerHTML = '<i class="bi bi-x-circle"></i>';
        btnAccept.className = 'btn-danger-custom';
    } else if (tipo === 'success') {
        iconContainer.innerHTML = '<i class="bi bi-check-circle"></i>';
        btnAccept.className = 'btn-success-custom';
    } else {
        iconContainer.innerHTML = '<i class="bi bi-info-circle"></i>';
        btnAccept.className = 'btn-primary-custom';
    }

    // Guardar callback
    confirmCallback = callback;

    // Mostrar
    overlay.classList.add('show');
}

function ocultarConfirmacion() {
    const overlay = document.getElementById('confirmOverlay');
    overlay.classList.remove('show');
    confirmCallback = null;
}

// Bind de botones del modal de confirmación
const btnCancel = document.getElementById('btnConfirmCancel');
const btnAccept = document.getElementById('btnConfirmAccept');

if (btnCancel) {
    btnCancel.addEventListener('click', ocultarConfirmacion);
}

if (btnAccept) {
    btnAccept.addEventListener('click', () => {
        if (confirmCallback) {
            confirmCallback();
        }
        ocultarConfirmacion();
    });
}

// ── 4. Acción de Logout ──
window.confirmarLogout = function (event) {
    event.preventDefault();
    mostrarConfirmacion(
        'Cerrar Sesión',
        '¿Está seguro de que desea salir del sistema?',
        'warning',
        () => {
            window.location.href = '../controller/AuthController.php?action=logout';
        }
    );
};

// ── 5. Confirmación para envíos de formularios destructivos ──
document.addEventListener('submit', function (e) {
    if (e.target.classList.contains('form-confirm')) {
        e.preventDefault();
        const form = e.target;
        const mensaje = form.dataset.confirmMsg || '¿Está seguro de realizar esta acción?';
        const tipo = form.dataset.confirmType || 'warning';

        mostrarConfirmacion('Confirmar Acción', mensaje, tipo, () => {
            // Eliminar la clase para que el submit pase la próxima vez
            form.classList.remove('form-confirm');
            form.submit();
        });
    }
});

// ── 6. Funciones para Reportes PDF ──
function descargarHistorialGlobal() {
    window.open('../controller/ReportesController.php?action=historial_global', '_blank');
}

function descargarFichaEvolucion(id_paciente) {
    window.open('../controller/ReportesController.php?action=ficha_evolucion&id_paciente=' + id_paciente, '_blank');
}

function imprimirTicketCita(id_cita) {
    window.open('../controller/PacienteController.php?action=ticket_cita&id_cita=' + id_cita, '_blank');
}
