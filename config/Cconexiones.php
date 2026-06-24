<?php
/**
 * Cconexiones.php
 * Configuración de conexión a la base de datos MySQL
 * Extensión: MySQLi (procedural)
 * Base de datos: practica
 */

$conexion = mysqli_connect('localhost', 'root', '', 'hospital');

// Verificar conexión
if (!$conexion) {
    die('<div style="text-align:center;padding:50px;font-family:sans-serif;">
        <h2 style="color:#DC2626;">Error de Conexión a la Base de Datos</h2>
        <p>' . mysqli_connect_error() . '</p>
        <p>Verifique que MySQL esté activo y la base de datos "practica" exista.</p>
    </div>');
}

// Establecer charset UTF-8 para caracteres especiales
mysqli_set_charset($conexion, 'utf8mb4');
?>