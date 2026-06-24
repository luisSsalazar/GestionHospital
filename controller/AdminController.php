<?php
/**
 * AdminController.php
 * Controlador del Panel de Administrador.
 * Gestiona: dashboard, CRUD usuarios, agendamiento, reagendamiento, reportes.
 */
session_start();

// ── Verificar autenticación y rol ──
if (!isset($_SESSION['id_login']) || $_SESSION['rol'] !== 'Administrador') {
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

$action  = $_GET['action'] ?? 'dashboard';
$mensaje = $_GET['msg'] ?? '';
$error   = $_GET['error'] ?? '';

switch ($action) {

    // ──────────────────────────────────────
    // DASHBOARD PRINCIPAL
    // ──────────────────────────────────────
    case 'dashboard':
        $titulo = 'Panel de Administración';

        // Estadísticas para las cards
        $conteoRoles   = $usuarioModel->contarPorRol();
        $conteoCitas   = $citaModel->contarPorEstado();
        $citasHoy      = $citaModel->citasDeHoy();
        $totalCitas    = $citaModel->contarTotal();
        $totalAtenciones = $atencionModel->contarTotal();

        $vista = __DIR__ . '/../view/admin/dashboard.php';
        break;

    // ──────────────────────────────────────
    // CREAR USUARIO (Paciente o Médico)
    // ──────────────────────────────────────
    case 'crear_usuario':
        $titulo = 'Crear Nuevo Usuario';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'cedula'       => trim($_POST['cedula'] ?? ''),
                'nombre'       => trim($_POST['nombre'] ?? ''),
                'apellido'     => trim($_POST['apellido'] ?? ''),
                'email'        => trim($_POST['email'] ?? ''),
                'telefono'     => trim($_POST['telefono'] ?? ''),
                'direccion'    => trim($_POST['direccion'] ?? ''),
                'contrasena'   => trim($_POST['contrasena'] ?? ''),
                'rol'          => trim($_POST['rol'] ?? ''),
                'especialidad' => trim($_POST['especialidad'] ?? '')
            ];

            if ($datos['rol'] === 'Medico') {
                $datos['telefono'] = null;
            }

            // Validaciones del servidor
            if (empty($datos['cedula']) || empty($datos['nombre']) || empty($datos['apellido']) ||
                empty($datos['contrasena']) || empty($datos['rol'])) {
                $error = 'Los campos Cédula, Nombre, Apellido, Contraseña y Rol son obligatorios.';
            } elseif (!empty($datos['telefono']) && !preg_match('/^[0-9]{10}$/', $datos['telefono'])) {
                $error = 'El número de teléfono debe contener exactamente 10 dígitos numéricos.';
            } elseif (strlen($datos['contrasena']) < 8 || strlen($datos['contrasena']) > 20) {
                $error = 'La contraseña debe tener entre 8 y 20 caracteres.';
            } elseif (!preg_match('/[a-zA-Z]/', $datos['contrasena'])) {
                $error = 'La contraseña debe contener al menos una letra.';
            } elseif (!preg_match('/[0-9]/', $datos['contrasena'])) {
                $error = 'La contraseña debe contener al menos un número.';
            } elseif (!in_array($datos['rol'], ['Medico', 'Paciente'])) {
                $error = 'Rol no válido. Solo puede crear Médicos o Pacientes.';
            } elseif ($datos['rol'] === 'Medico' && empty($datos['especialidad'])) {
                $error = 'La especialidad es obligatoria para médicos.';
            } else {
                $resultado = $usuarioModel->crearUsuario($datos);
                if ($resultado['exito']) {
                    if (isset($_POST['origen']) && $_POST['origen'] === 'modal') {
                        header('Location: AdminController.php?action=listar_usuarios&msg=' . urlencode($resultado['mensaje']));
                        exit;
                    }
                    $mensaje = $resultado['mensaje'];
                } else {
                    if (isset($_POST['origen']) && $_POST['origen'] === 'modal') {
                        header('Location: AdminController.php?action=listar_usuarios&error=' . urlencode($resultado['mensaje']));
                        exit;
                    }
                    $error = $resultado['mensaje'];
                }
            }
        }

        $vista = __DIR__ . '/../view/admin/crear_usuario.php';
        break;

    // ──────────────────────────────────────
    // ACTUALIZAR USUARIO
    // ──────────────────────────────────────
    case 'actualizar_usuario':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_usuario = intval($_POST['id_usuario'] ?? 0);
            $rol = trim($_POST['rol'] ?? '');
            $datos = [
                'nombre'      => trim($_POST['nombre'] ?? ''),
                'apellido'    => trim($_POST['apellido'] ?? ''),
                'email'       => !empty($_POST['email']) ? trim($_POST['email']) : null,
                'telefono'    => !empty($_POST['telefono']) ? trim($_POST['telefono']) : null,
                'contrasena'  => trim($_POST['contrasena'] ?? ''),
                'rol'         => $rol,
                'id_paciente' => intval($_POST['id_paciente'] ?? 0),
                'id_medico'   => intval($_POST['id_medico'] ?? 0)
            ];

            if ($rol === 'Medico') {
                $datos['telefono'] = null;
            }

            if ($id_usuario <= 0 || empty($rol) || !in_array($rol, ['Medico', 'Paciente'])) {
                $error = 'Solicitud de actualización inválida.';
            } elseif (empty($datos['nombre']) || empty($datos['apellido'])) {
                $error = 'Nombre y apellido son obligatorios.';
            } elseif ($rol === 'Paciente' && !empty($datos['telefono']) && !preg_match('/^[0-9]{10}$/', $datos['telefono'])) {
                $error = 'El número de teléfono debe contener exactamente 10 dígitos numéricos.';
            } elseif (!empty($datos['contrasena']) && (strlen($datos['contrasena']) < 8 || strlen($datos['contrasena']) > 20)) {
                $error = 'La contraseña debe tener entre 8 y 20 caracteres.';
            } elseif (!empty($datos['contrasena']) && !preg_match('/[a-zA-Z]/', $datos['contrasena'])) {
                $error = 'La contraseña debe contener al menos una letra.';
            } elseif (!empty($datos['contrasena']) && !preg_match('/[0-9]/', $datos['contrasena'])) {
                $error = 'La contraseña debe contener al menos un número.';
            } else {
                $resultado = $usuarioModel->actualizarUsuario($id_usuario, $datos);
                if ($resultado['exito']) {
                    header('Location: AdminController.php?action=listar_usuarios&msg=' . urlencode($resultado['mensaje']));
                    exit;
                }
                $error = $resultado['mensaje'];
            }
        } else {
            $error = 'Método de solicitud no válido para actualización.';
        }

        header('Location: AdminController.php?action=listar_usuarios&error=' . urlencode($error));
        exit;
        break;

    // ──────────────────────────────────────
    // LISTAR USUARIOS
    // ──────────────────────────────────────
    case 'listar_usuarios':
        $titulo = 'Gestión de Usuarios';
        $filtroRol = $_GET['filtro_rol'] ?? '';
        $usuarios = $usuarioModel->obtenerUsuarios($filtroRol ?: null);

        // Acción de cambio de estado
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_estado'])) {
            $id_usuario = intval($_POST['id_usuario']);
            $nuevo_estado = intval($_POST['nuevo_estado']);
            if ($usuarioModel->cambiarEstado($id_usuario, $nuevo_estado)) {
                $mensaje = 'Estado del usuario actualizado.';
                $usuarios = $usuarioModel->obtenerUsuarios($filtroRol ?: null);
            } else {
                $error = 'Error al cambiar el estado del usuario.';
            }
        }

        $vista = __DIR__ . '/../view/admin/listar_usuarios.php';
        break;

    // ──────────────────────────────────────
    // AGENDAR CITA (Admin busca por cédula)
    // ──────────────────────────────────────
    case 'agendar_cita':
        $titulo = 'Agendar Cita Médica';
        $medicos = $usuarioModel->obtenerMedicos();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'fecha'       => trim($_POST['fecha'] ?? ''),
                'hora'        => trim($_POST['hora'] ?? ''),
                'id_paciente' => intval($_POST['id_paciente'] ?? 0),
                'id_medico'   => intval($_POST['id_medico'] ?? 0)
            ];

            if (empty($datos['fecha']) || empty($datos['hora']) || $datos['id_paciente'] <= 0 || $datos['id_medico'] <= 0) {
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

        $vista = __DIR__ . '/../view/admin/agendar_cita.php';
        break;

    // ──────────────────────────────────────
    // REAGENDAR CITAS PENDIENTES O CANCELADAS
    // ──────────────────────────────────────
    case 'reagendar_cita':
        $titulo = 'Reagendar Citas Pendientes o Canceladas';
        $citasCanceladas = $citaModel->obtenerCitasCanceladas();
        $medicos = $usuarioModel->obtenerMedicos();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_cita     = intval($_POST['id_cita'] ?? 0);
            $nueva_fecha = trim($_POST['nueva_fecha'] ?? '');
            $nueva_hora  = trim($_POST['nueva_hora'] ?? '');
            $id_medico   = intval($_POST['id_medico'] ?? 0);

            error_log("AdminController::reagendar_cita - ID recibido: {$id_cita}");
            error_log("AdminController::reagendar_cita - Datos: fecha={$nueva_fecha}, hora={$nueva_hora}, id_medico={$id_medico}");

            if ($id_cita <= 0 || empty($nueva_fecha) || empty($nueva_hora)) {
                $error = 'Datos incompletos para reagendar.';
            } else {
                $resultado = $citaModel->reagendarCita($id_cita, $nueva_fecha, $nueva_hora, $id_medico > 0 ? $id_medico : null);
                if ($resultado['exito']) {
                    $mensaje = $resultado['mensaje'];
                    $citasCanceladas = $citaModel->obtenerCitasCanceladas();
                } else {
                    error_log("AdminController::reagendar_cita error [id_cita={$id_cita}]: " . $resultado['mensaje']);
                    $error = $resultado['mensaje'];
                }
            }
        }

        $vista = __DIR__ . '/../view/admin/reagendar_cita.php';
        break;

    // ──────────────────────────────────────
    // REPORTES Y ESTADÍSTICAS
    // ──────────────────────────────────────
    case 'reportes':
        $titulo = 'Reportes y Estadísticas';
        $estadisticas   = $reporteModel->obtenerEstadisticasGlobales();
        $citasPorMes    = $reporteModel->citasPorMes();
        $citasPorMedico = $reporteModel->citasPorMedico();
        $especialidades = $reporteModel->distribucionEspecialidades();

        $vista = __DIR__ . '/../view/admin/reportes.php';
        break;

    // ──────────────────────────────────────
    // EXPORTAR REPORTE PDF
    // ──────────────────────────────────────
    case 'exportar_pdf_pacientes':
        $estadisticas = $reporteModel->obtenerEstadisticasGlobales();
        $reporteModel->generarReportePacientesPDF($estadisticas);
        exit;
        break;

    case 'exportar_pdf_historial':
        $reporteModel->generarHistorialMaestroPDF();
        exit;
        break;

    case 'exportar_pdf':
        $estadisticas   = $reporteModel->obtenerEstadisticasGlobales();
        $citasPorMes    = $reporteModel->citasPorMes();
        $citasPorMedico = $reporteModel->citasPorMedico();
        $reporteModel->generarReporteAdminPDF($estadisticas, $citasPorMes, $citasPorMedico);
        exit;
        break;

    // ──────────────────────────────────────
    // DEFAULT
    // ──────────────────────────────────────
    default:
        header('Location: AdminController.php?action=dashboard');
        exit;
        break;
}

// ── Cargar la plantilla con la vista correspondiente ──
require_once __DIR__ . '/../view/Plantilla.php';
?>
