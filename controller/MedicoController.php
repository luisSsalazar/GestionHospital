<?php
/**
 * MedicoController.php
 * Controlador del Panel de Médico.
 * Gestiona: dashboard, citas pendientes, atención médica (diagnóstico → receta),
 * historial del paciente (solo con este médico), agendar seguimiento.
 */
session_start();

// ── Verificar autenticación y rol ──
if (!isset($_SESSION['id_login']) || $_SESSION['rol'] !== 'Medico') {
    header('Location: ../Index.html');
    exit;
}

require_once __DIR__ . '/../config/Cconexiones.php';
require_once __DIR__ . '/../Models/UsuarioModel.php';
require_once __DIR__ . '/../Models/CitaModel.php';
require_once __DIR__ . '/../Models/AtencionModel.php';

$usuarioModel  = new UsuarioModel($conexion);
$citaModel     = new CitaModel($conexion);
$atencionModel = new AtencionModel($conexion);

$id_medico = $_SESSION['id_medico'];
$action    = $_GET['action'] ?? 'dashboard';
$mensaje   = '';
$error     = '';

switch ($action) {

    // ──────────────────────────────────────
    // DASHBOARD PRINCIPAL
    // ──────────────────────────────────────
    case 'dashboard':
        $titulo = 'Panel del Médico';

        // Citas pendientes (Confirmadas) del médico
        $citasPendientes = $citaModel->obtenerCitasPorMedico($id_medico, 'Confirmada');
        $citasAtendidas  = $citaModel->obtenerCitasPorMedico($id_medico, 'Atendida');
        $totalPendientes = count($citasPendientes);
        $totalAtendidas  = count($citasAtendidas);
        $totalCitasMedico = $totalPendientes + $totalAtendidas;

        $vista = __DIR__ . '/../view/medico/dashboard.php';
        break;

    // ──────────────────────────────────────
    // CITAS PENDIENTES
    // ──────────────────────────────────────
    case 'citas_pendientes':
        $titulo = 'Mis Citas Pendientes';
        $citasPendientes = $citaModel->obtenerCitasPorMedico($id_medico, 'Confirmada');
        $citasCanceladas = $citaModel->obtenerCitasPorMedico($id_medico, 'Cancelada');

        $vista = __DIR__ . '/../view/medico/citas_pendientes.php';
        break;

    // ──────────────────────────────────────
    // ATENDER CITA (Diagnóstico → Receta secuencial)
    // ──────────────────────────────────────
    case 'atender_cita':
        $titulo = 'Atender Cita';
        $id_cita = intval($_GET['id_cita'] ?? 0);

        if ($id_cita <= 0) {
            header('Location: MedicoController.php?action=citas_pendientes');
            exit;
        }

        $cita = $citaModel->obtenerCitaPorId($id_cita);

        // Verificar que la cita pertenece a este médico
        if (!$cita || $cita['id_medico'] != $id_medico) {
            header('Location: MedicoController.php?action=citas_pendientes&error=' . urlencode('Cita no encontrada o no autorizado.'));
            exit;
        }

        // Verificar que la cita está confirmada
        if ($cita['estado'] !== 'Confirmada') {
            header('Location: MedicoController.php?action=citas_pendientes&error=' . urlencode('Esta cita ya fue atendida o cancelada.'));
            exit;
        }

        // Historial previo de este paciente con este médico
        $historialPrevio = $atencionModel->obtenerHistorialPacientePorMedico($cita['id_paciente'], $id_medico);

        // Procesar formulario de atención
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $diagnostico   = trim($_POST['diagnostico'] ?? '');
            $receta_medica = trim($_POST['receta_medica'] ?? '');

            if (empty($diagnostico)) {
                $error = 'El diagnóstico es obligatorio.';
            } elseif (empty($receta_medica)) {
                $error = 'La receta médica es obligatoria.';
            } else {
                $resultado = $atencionModel->crearAtencion([
                    'id_cita'       => $id_cita,
                    'diagnostico'   => $diagnostico,
                    'receta_medica' => $receta_medica
                ]);

                if ($resultado['exito']) {
                    $mensaje = $resultado['mensaje'];
                    // Recargar datos de la cita
                    $cita = $citaModel->obtenerCitaPorId($id_cita);
                } else {
                    $error = $resultado['mensaje'];
                }
            }
        }

        $vista = __DIR__ . '/../view/medico/atender_cita.php';
        break;

    // ──────────────────────────────────────
    // HISTORIAL DEL PACIENTE (Solo atenciones con este médico)
    // ──────────────────────────────────────
    case 'historial_paciente':
        $titulo = 'Historial del Paciente';
        $id_paciente = intval($_GET['id_paciente'] ?? 0);

        if ($id_paciente <= 0) {
            header('Location: MedicoController.php?action=citas_pendientes');
            exit;
        }

        $paciente  = $usuarioModel->obtenerPacientePorId($id_paciente);
        $historial = $atencionModel->obtenerHistorialPacientePorMedico($id_paciente, $id_medico);

        if (!$paciente) {
            header('Location: MedicoController.php?action=citas_pendientes&error=' . urlencode('Paciente no encontrado.'));
            exit;
        }

        $vista = __DIR__ . '/../view/medico/historial_paciente.php';
        break;

    // ──────────────────────────────────────
    // AGENDAR SEGUIMIENTO (al paciente actual)
    // ──────────────────────────────────────
    case 'agendar_seguimiento':
        $titulo = 'Agendar Cita de Seguimiento';
        $id_paciente = intval($_GET['id_paciente'] ?? 0);
        $id_cita = 0; // Inicializar para la vista (solo se usa en reagendar)

        $paciente = null;
        if ($id_paciente > 0) {
            $paciente = $usuarioModel->obtenerPacientePorId($id_paciente);
            if (!$paciente) {
                header('Location: MedicoController.php?action=citas_pendientes&error=' . urlencode('Paciente no válido.'));
                exit;
            }
        } else {
            // Si no hay id_paciente, se cargarán todos los pacientes para que el médico seleccione uno.
            $pacientesLista = $usuarioModel->obtenerPacientes();
        }

        // Procesar formulario
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_paciente_post = intval($_POST['id_paciente'] ?? $id_paciente);
            
            $datos = [
                'fecha'       => trim($_POST['fecha'] ?? ''),
                'hora'        => trim($_POST['hora'] ?? ''),
                'id_paciente' => $id_paciente_post,
                'id_medico'   => $id_medico
            ];

            if (empty($datos['fecha']) || empty($datos['hora'])) {
                $error = 'Fecha y hora son obligatorios.';
            } else {
                $resultado = $citaModel->crearCita($datos);
                if ($resultado['exito']) {
                    $mensaje = $resultado['mensaje'];
                } else {
                    $error = $resultado['mensaje'];
                }
            }
        }

        $vista = __DIR__ . '/../view/medico/agendar_seguimiento.php';
        break;

    // ──────────────────────────────────────
    // REAGENDAR CITA (Médico: solicitar reagendamiento)
    // ──────────────────────────────────────
    case 'reagendar_cita':
        $titulo = 'Reagendar Cita';
        $id_cita = intval($_GET['id_cita'] ?? 0);
        $id_paciente = intval($_GET['id_paciente'] ?? 0); // Capturar desde GET

        $cita = $citaModel->obtenerCitaPorId($id_cita);
        if (!$cita || $cita['id_medico'] != $id_medico) {
            header('Location: MedicoController.php?action=citas_pendientes&error=' . urlencode('Cita no autorizada.'));
            exit;
        }

        // Si id_paciente no viene en GET, extraerlo del objeto $cita
        if ($id_paciente <= 0) {
            $id_paciente = $cita['id_paciente'];
        }

        // Obtener información del paciente para mostrar en la vista
        $paciente = $usuarioModel->obtenerPacientePorId($id_paciente);

        // Procesar formulario
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nueva_fecha = trim($_POST['nueva_fecha'] ?? '');
            $nueva_hora  = trim($_POST['nueva_hora'] ?? '');

            if (empty($nueva_fecha) || empty($nueva_hora)) {
                $error = 'Fecha y hora son obligatorios para reagendar.';
            } else {
                // Cancelar primero
                $citaModel->cancelarCita($id_cita);
                // Reagendar (cambia estado de Cancelada a Confirmada)
                $resultado = $citaModel->reagendarCita($id_cita, $nueva_fecha, $nueva_hora, $id_medico);
                if ($resultado['exito']) {
                    $mensaje = $resultado['mensaje'];
                    $cita = $citaModel->obtenerCitaPorId($id_cita);
                } else {
                    $error = $resultado['mensaje'];
                }
            }
        }

        $vista = __DIR__ . '/../view/medico/agendar_seguimiento.php';
        break;

    // ──────────────────────────────────────
    // DEFAULT
    // ──────────────────────────────────────
    default:
        header('Location: MedicoController.php?action=dashboard');
        exit;
        break;
}

// ── Cargar la plantilla ──
require_once __DIR__ . '/../view/Plantilla.php';
?>
