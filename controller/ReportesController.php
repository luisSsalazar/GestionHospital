<?php
/**
 * ReportesMedico.php
 * Controlador exclusivo para generación de PDFs del Rol Médico.
 *
 * Acciones disponibles (GET):
 *   ?action=historial_global          → Historial de todos los pacientes atendidos
 *   ?action=ficha_evolucion&id_paciente=X → Ficha de evolución clínica de un paciente
 *
 * Seguridad:
 *   - Verifica sesión activa y rol === 'Medico' antes de cualquier acción.
 *   - Las consultas SQL usan sentencias preparadas (MySQLi).
 *   - En ficha_evolucion, verifica que el paciente tenga atenciones con ESTE médico.
 */
session_start();

// ── Verificar autenticación y rol ──
if (!isset($_SESSION['id_login']) || $_SESSION['rol'] !== 'Medico') {
    header('Location: ../Index.html');
    exit;
}

require_once __DIR__ . '/../config/Cconexiones.php';
require_once __DIR__ . '/../Models/UsuarioModel.php';
require_once __DIR__ . '/../Models/ReporteModel.php';

$usuarioModel = new UsuarioModel($conexion);
$reporteModel = new ReporteModel($conexion);

$id_login = (int) $_SESSION['id_login'];
$id_medico = (int) $_SESSION['id_medico'];
$action    = $_GET['action'] ?? '';

// ── Datos del médico logueado ──
$medico = $usuarioModel->obtenerUsuarioPorId($id_login);
if (!$medico) {
    header('Location: MedicoController.php?action=dashboard');
    exit;
}

switch ($action) {

    // ──────────────────────────────────────
    // REPORTE 1: HISTORIAL GLOBAL DEL MÉDICO
    // ──────────────────────────────────────
    case 'historial_global':
        $pacientes = $reporteModel->obtenerPacientesAtendidosPorMedico($id_medico);

        // Generar y enviar PDF (llama a Output('I', ...) internamente)
        $reporteModel->generarHistorialGlobalMedicoPDF($pacientes, $medico);
        exit;

    // ──────────────────────────────────────
    // REPORTE 2: FICHA DE EVOLUCIÓN CLÍNICA
    // ──────────────────────────────────────
    case 'ficha_evolucion':
        $id_paciente = (int) ($_GET['id_paciente'] ?? 0);

        if ($id_paciente <= 0) {
            header('Location: MedicoController.php?action=citas_pendientes');
            exit;
        }

        // Obtener datos del paciente usando el ID clínico de paciente
        $paciente = $usuarioModel->obtenerPacientePorId($id_paciente);
        if (!$paciente) {
            header('Location: MedicoController.php?action=citas_pendientes&error=' .
                urlencode('Paciente no encontrado o no válido.'));
            exit;
        }

        // Obtener evoluciones (solo citas 'Atendida' de ESTE médico con ESTE paciente)
        $evoluciones = $reporteModel->obtenerEvolucionPacientePorMedico($id_paciente, $id_medico);

        // Verificar que existan atenciones → seguridad de propiedad
        if (empty($evoluciones)) {
            header('Location: MedicoController.php?action=historial_paciente&id_paciente=' .
                $id_paciente . '&error=' .
                urlencode('No existen atenciones registradas para generar la ficha.'));
            exit;
        }

        // Generar y enviar PDF
        $reporteModel->generarFichaEvolucionPDF($evoluciones, $paciente, $medico);
        exit;

    // ──────────────────────────────────────
    // DEFAULT: acción inválida
    // ──────────────────────────────────────
    default:
        header('Location: MedicoController.php?action=dashboard');
        exit;
}
?>
