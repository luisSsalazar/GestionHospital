<?php
/**
 * Plantilla.php
 * Layout principal del sistema. Incluye Sidebar, Top Navbar y Footer.
 * El contenido central se carga dinámicamente desde el controlador que la invoca a través de la variable $vista.
 */

// Asegurarse de que el usuario esté autenticado antes de renderizar la plantilla
if (!isset($_SESSION['id_login'])) {
    header('Location: ../Index.html');
    exit;
}

$rol = $_SESSION['rol'];
$nombreUsuario = $_SESSION['nombre'] . ' ' . $_SESSION['apellido'];
$especialidad = $_SESSION['especialidad'] ?? '';
$iniciales = strtoupper(substr($_SESSION['nombre'], 0, 1) . substr($_SESSION['apellido'], 0, 1));

// Variables para alertas que los controladores pueden pasar
$msgExito = $mensaje ?? '';
$msgError = $error ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($titulo) ? $titulo . ' - Gestión Hospitalaria' : 'Gestión Hospitalaria' ?></title>
    <!-- CSS locales -->
    <link rel="stylesheet" href="../public/css/bootstrap.css?v=2">
    <link rel="stylesheet" href="../public/fonts/bootstrap-icons.css?v=2">
    <link rel="stylesheet" href="../public/css/estilos.css?v=2">
</head>
<body>
    <div class="app-layout">
        
        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="bi bi-hospital"></i>
                </div>
                <div class="sidebar-title">
                    <h2>Gestión</h2>
                    <p>Hospitalaria</p>
                </div>
            </div>

            <!-- Info de usuario -->
            <div class="sidebar-user">
                <div class="user-avatar"><?= $iniciales ?></div>
                <div class="user-info">
                    <div class="user-name" title="<?= $nombreUsuario ?>"><?= $nombreUsuario ?></div>
                    <div class="user-role"><?= $rol ?> <?= $especialidad ? " - $especialidad" : "" ?></div>
                </div>
            </div>

            <!-- Navegación por rol -->
            <nav class="sidebar-nav">
                <div class="nav-section">Menú Principal</div>

                <?php if ($rol === 'Administrador'): ?>
                    <a href="AdminController.php?action=dashboard" class="nav-link <?= ($action == 'dashboard') ? 'active' : '' ?>">
                        <i class="bi bi-grid-1x2"></i> Dashboard
                    </a>
                    <a href="AdminController.php?action=listar_usuarios" class="nav-link <?= ($action == 'listar_usuarios') ? 'active' : '' ?>">
                        <i class="bi bi-people"></i> Usuarios
                    </a>
                    <a href="AdminController.php?action=agendar_cita" class="nav-link <?= ($action == 'agendar_cita') ? 'active' : '' ?>">
                        <i class="bi bi-calendar-plus"></i> Agendar Cita
                    </a>
                    <a href="AdminController.php?action=reagendar_cita" class="nav-link <?= ($action == 'reagendar_cita') ? 'active' : '' ?>">
                        <i class="bi bi-calendar-x"></i> Reagendar Canceladas
                    </a>
                    <a href="AdminController.php?action=reportes" class="nav-link <?= ($action == 'reportes') ? 'active' : '' ?>">
                        <i class="bi bi-pie-chart"></i> Reportes
                    </a>
                <?php elseif ($rol === 'Medico'): ?>
                    <a href="MedicoController.php?action=dashboard" class="nav-link <?= ($action == 'dashboard') ? 'active' : '' ?>">
                        <i class="bi bi-grid-1x2"></i> Dashboard
                    </a>
                    <a href="MedicoController.php?action=citas_pendientes" class="nav-link <?= in_array($action, ['citas_pendientes', 'atender_cita']) ? 'active' : '' ?>">
                        <i class="bi bi-card-checklist"></i> Citas Pendientes
                    </a>
                <?php elseif ($rol === 'Paciente'): ?>
                    <a href="PacienteController.php?action=dashboard" class="nav-link <?= ($action == 'dashboard') ? 'active' : '' ?>">
                        <i class="bi bi-grid-1x2"></i> Mi Panel
                    </a>
                    <a href="PacienteController.php?action=agendar_cita" class="nav-link <?= ($action == 'agendar_cita') ? 'active' : '' ?>">
                        <i class="bi bi-calendar-plus"></i> Agendar Cita
                    </a>
                    <a href="PacienteController.php?action=mis_citas" class="nav-link <?= ($action == 'mis_citas') ? 'active' : '' ?>">
                        <i class="bi bi-calendar-check"></i> Mis Citas
                    </a>
                    <a href="PacienteController.php?action=historial" class="nav-link <?= in_array($action, ['historial', 'ficha_cita']) ? 'active' : '' ?>">
                        <i class="bi bi-journal-medical"></i> Mi Historial
                    </a>
                <?php endif; ?>

                <div class="nav-section mt-4">Sistema</div>
                
                <!-- Botón de Ayuda (Abre Modal, sin importar el rol) -->
                <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#ayudaModal">
                    <i class="bi bi-question-circle"></i> Ayuda
                </a>
                
                <!-- Logout -->
                <a href="#" class="nav-link text-danger mt-2" onclick="confirmarLogout(event)">
                    <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                </a>
            </nav>
        </aside>

        <!-- CONTENIDO PRINCIPAL -->
        <main class="main-content">
            
            <!-- NAVBAR SUPERIOR -->
            <header class="top-navbar">
                <button class="sidebar-toggle" id="btnToggleSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title d-none d-md-block"><?= isset($titulo) ? $titulo : 'Gestión Hospitalaria' ?></h1>
                
                <div class="navbar-actions">
                    <span class="d-none d-sm-block text-muted-custom small me-2"><?= date('d M Y') ?></span>
                    <button class="btn-icon" data-bs-toggle="modal" data-bs-target="#ayudaModal" title="Ayuda">
                        <i class="bi bi-info-circle"></i>
                    </button>
                    <!-- User dropdown opcional o simplemente un icono de cuenta -->
                    <div class="btn-icon">
                        <i class="bi bi-person-circle"></i>
                    </div>
                </div>
            </header>

            <!-- ÁREA DE CONTENIDO DINÁMICO -->
            <div class="content-area fade-in">
                
                <!-- Alertas globales -->
                <?php if (!empty($msgExito)): ?>
                    <div class="alert-custom alert-success-custom">
                        <i class="bi bi-check-circle-fill"></i>
                        <span><?= $msgExito ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($msgError)): ?>
                    <div class="alert-custom alert-error-custom">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= $msgError ?></span>
                    </div>
                <?php endif; ?>

                <!-- Cargar la vista específica del controlador -->
                <?php 
                    if (isset($vista) && file_exists($vista)) {
                        include $vista;
                    } else {
                        echo '<div class="alert alert-warning">Vista no encontrada.</div>';
                    }
                ?>
                
            </div>
        </main>
    </div>

    <!-- INCLUIR MODAL DE AYUDA ESPECÍFICO SEGÚN ROL -->
    <?php
        $ayuda_path = '';
        if ($rol === 'Administrador') {
            $ayuda_path = __DIR__ . '/admin/ayuda_modal.php';
        } elseif ($rol === 'Medico') {
            $ayuda_path = __DIR__ . '/medico/ayuda_modal.php';
        } elseif ($rol === 'Paciente') {
            $ayuda_path = __DIR__ . '/paciente/ayuda_modal.php';
        }
        if (file_exists($ayuda_path)) {
            include $ayuda_path;
        }
    ?>

    <!-- Overlay global para confirmaciones (SweetAlert-style) -->
    <div class="confirm-overlay" id="confirmOverlay">
        <div class="confirm-box" id="confirmBox">
            <div class="confirm-icon" id="confirmIcon">
                <i class="bi bi-question-lg"></i>
            </div>
            <h4 id="confirmTitle">¿Está seguro?</h4>
            <p id="confirmMessage">Esta acción no se puede deshacer.</p>
            <div class="confirm-actions">
                <button type="button" class="btn-secondary-custom" id="btnConfirmCancel">Cancelar</button>
                <button type="button" class="btn-primary-custom" id="btnConfirmAccept">Aceptar</button>
            </div>
        </div>
    </div>

    <!-- Scripts globales -->
    <script src="../public/js/bootstrap.bundle.min.js"></script>
    <?php if ($rol === 'Administrador' && $action === 'reportes'): ?>
        <!-- Incluir Chart.js solo cuando se necesite -->
        <script src="../public/js/chart.min.js"></script>
    <?php endif; ?>
    
    <!-- Scripts de la app -->
    <script src="../public/js/validaciones.js?v=2"></script>
    <script src="../public/js/app.js?v=2"></script>
    
    <!-- Script para agendamiento si aplica -->
    <?php if (in_array($action, ['agendar_cita', 'reagendar_cita', 'agendar_seguimiento', 'mis_citas'])): ?>
        <script src="../public/js/agendamiento.js"></script>
    <?php endif; ?>
    
    <!-- Script para gráficas del admin si aplica -->
    <?php if ($rol === 'Administrador' && $action === 'reportes'): ?>
        <script src="../public/js/charts.js"></script>
    <?php endif; ?>
</body>
</html>
