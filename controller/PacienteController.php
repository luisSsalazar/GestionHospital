<?php
/**
 * PacienteController.php
 * Controlador del Panel de Paciente.
 * Gestiona: dashboard, agendar cita propia, mis citas, historial,
 * ficha de cita (preview) y generación de PDF individual.
 */
session_start();

// ── Verificar autenticación y rol ──
if (!isset($_SESSION['id_login']) || $_SESSION['rol'] !== 'Paciente') {
    header('Location: ../Index.html');
    exit;
}

require_once __DIR__ . '/../config/Cconexiones.php';
require_once __DIR__ . '/../Models/UsuarioModel.php';
require_once __DIR__ . '/../Models/CitaModel.php';
require_once __DIR__ . '/../Models/AtencionModel.php';
require_once __DIR__ . '/../Models/ReporteModel.php';

$usuarioModel  = new UsuarioModel($conexion);
$citaModel     = new CitaModel($conexion);
$atencionModel = new AtencionModel($conexion);
$reporteModel  = new ReporteModel($conexion);

$id_paciente = $_SESSION['id_paciente'];
$action      = $_GET['action'] ?? 'dashboard';
$mensaje     = '';
$error       = '';

switch ($action) {

    // ──────────────────────────────────────
    // DASHBOARD PRINCIPAL
    // ──────────────────────────────────────
    case 'dashboard':
        $titulo = 'Mi Panel';

        // Datos del paciente
        $paciente = $usuarioModel->obtenerUsuarioPorId($id_paciente);

        // Citas del paciente
        $misCitas    = $citaModel->obtenerCitasPorPaciente($id_paciente);
        $pendientes  = array_filter($misCitas, fn($c) => $c['estado'] === 'Confirmada');
        $atendidas   = array_filter($misCitas, fn($c) => $c['estado'] === 'Atendida');

        $vista = __DIR__ . '/../view/paciente/dashboard.php';
        break;

    // ──────────────────────────────────────
    // AGENDAR CITA (El paciente agenda por sí mismo)
    // ──────────────────────────────────────
    case 'agendar_cita':
        $titulo = 'Agendar Nueva Cita';
        $medicos = $usuarioModel->obtenerMedicos();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'fecha'       => trim($_POST['fecha'] ?? ''),
                'hora'        => trim($_POST['hora'] ?? ''),
                'id_paciente' => $id_paciente, // Usa su propia sesión
                'id_medico'   => intval($_POST['id_medico'] ?? 0)
            ];

            if (empty($datos['fecha']) || empty($datos['hora']) || $datos['id_medico'] <= 0) {
                $error = 'Todos los campos son obligatorios.';
            } else {
                $resultado = $citaModel->crearCita($datos);
                if ($resultado['exito']) {
                    $mensaje = $resultado['mensaje'];
                } else {
                    $error = $resultado['mensaje'];
                }
            }
        }

        $vista = __DIR__ . '/../view/paciente/agendar_cita.php';
        break;

    // ──────────────────────────────────────
    // MIS CITAS (todas)
    // ──────────────────────────────────────
    case 'mis_citas':
        $titulo = 'Mis Citas';
        $misCitas = $citaModel->obtenerCitasPorPaciente($id_paciente);
        $medicos = $usuarioModel->obtenerMedicos();

        $vista = __DIR__ . '/../view/paciente/mis_citas.php';
        break;

    // ──────────────────────────────────────
    // CANCELAR CITA
    // ──────────────────────────────────────
    case 'cancelar_cita':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_cita = intval($_POST['id_cita'] ?? 0);
            $cita = $citaModel->obtenerCitaPorId($id_cita);
            if ($cita && $cita['id_paciente'] == $id_paciente && $cita['estado'] === 'Confirmada') {
                $citaModel->cancelarCita($id_cita);
            }
        }
        header('Location: PacienteController.php?action=mis_citas');
        exit;
        break;

    // ──────────────────────────────────────
    // REAGENDAR CITA
    // ──────────────────────────────────────
    case 'reagendar_cita':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_cita = intval($_POST['id_cita'] ?? 0);
            $nueva_fecha = trim($_POST['nueva_fecha'] ?? '');
            $nueva_hora = trim($_POST['nueva_hora'] ?? '');
            $id_medico = intval($_POST['id_medico'] ?? 0);
            
            $cita = $citaModel->obtenerCitaPorId($id_cita);
            if ($cita && $cita['id_paciente'] == $id_paciente && $cita['estado'] === 'Cancelada') {
                $citaModel->reagendarCita($id_cita, $nueva_fecha, $nueva_hora, $id_medico > 0 ? $id_medico : null);
            }
        }
        header('Location: PacienteController.php?action=mis_citas');
        exit;
        break;

    // ──────────────────────────────────────
    // HISTORIAL MÉDICO (Diagnósticos y recetas de citas atendidas)
    // ──────────────────────────────────────
    case 'historial':
        $titulo = 'Mi Historial Médico';
        $historial = $atencionModel->obtenerHistorialPaciente($id_paciente);

        $vista = __DIR__ . '/../view/paciente/historial.php';
        break;

    // ──────────────────────────────────────
    // FICHA DE CITA (Vista previa para PDF)
    // ──────────────────────────────────────
    case 'ficha_cita':
        $titulo = 'Ficha de Consulta';
        $id_atencion = intval($_GET['id_atencion'] ?? 0);

        if ($id_atencion <= 0) {
            header('Location: PacienteController.php?action=historial');
            exit;
        }

        // Obtener atención de esta consulta
        $atencion = $atencionModel->obtenerAtencionPorId($id_atencion);

        // Verificar que pertenece a este paciente
        if (!$atencion || $atencion['id_paciente'] != $id_paciente) {
            header('Location: PacienteController.php?action=historial&error=' . urlencode('Consulta no encontrada.'));
            exit;
        }

        $vista = __DIR__ . '/../view/paciente/ficha_cita.php';
        break;

    // ──────────────────────────────────────
    // DESCARGAR PDF DE FICHA
    // ──────────────────────────────────────
    case 'descargar_pdf':
        $id_atencion = intval($_GET['id_atencion'] ?? 0);

        if ($id_atencion <= 0) {
            header('Location: PacienteController.php?action=historial');
            exit;
        }

        $atencion = $atencionModel->obtenerAtencionPorId($id_atencion);

        // Verificar que pertenece a este paciente
        if (!$atencion || $atencion['id_paciente'] != $id_paciente) {
            header('Location: PacienteController.php?action=historial&error=' . urlencode('No autorizado.'));
            exit;
        }

        // Generar y enviar PDF
        $reporteModel->generarFichaCitaPDF($atencion);
        exit;
        break;

    // ──────────────────────────────────────
    // TICKET DE CITA (Recordatorio imprimible)
    // ──────────────────────────────────────
    case 'ticket_cita':
        $id_cita = intval($_GET['id_cita'] ?? 0);

        if ($id_cita <= 0) {
            header('Location: PacienteController.php?action=mis_citas');
            exit;
        }

        // Obtener detalle de la cita verificando propiedad
        $citaTicket = $reporteModel->obtenerDetalleCitaParaTicket($id_cita, $id_paciente);

        // Verificar que la cita pertenece a este paciente
        if (!$citaTicket) {
            header('Location: PacienteController.php?action=mis_citas&error=' .
                urlencode('Cita no encontrada o no autorizada.'));
            exit;
        }

        // Solo permitir ticket para citas Confirmadas
        if ($citaTicket['estado'] !== 'Confirmada') {
            header('Location: PacienteController.php?action=mis_citas&error=' .
                urlencode('Solo se puede imprimir el recordatorio de citas con estado Confirmada.'));
            exit;
        }

        // Generar y enviar PDF ticket
        $reporteModel->generarTicketCitaPDF($citaTicket);
        exit;
        break;

    // ──────────────────────────────────────
    // DEFAULT
    // ──────────────────────────────────────
    default:
        header('Location: PacienteController.php?action=dashboard');
        exit;
        break;
}

// ── Cargar la plantilla ──
require_once __DIR__ . '/../view/Plantilla.php';
?>
