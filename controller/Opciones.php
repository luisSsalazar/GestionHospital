<?php
// controller/Opciones.php
require_once __DIR__ . '/../config/Cconexiones.php';
require_once __DIR__ . '/../Models/UsuarioModel.php';

// Cabecera estricta JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    if ($_POST['accion'] === 'insertar_usuario') {
        try {
            $usuarioModel = new UsuarioModel($conexion);
            
            // Recolección de datos
            $datos = [
                'cedula'       => trim($_POST['cedula'] ?? ''),
                'nombre'       => trim($_POST['nombre'] ?? ''),
                'apellido'     => trim($_POST['apellido'] ?? ''),
                // Convertimos vacíos a null para evitar violaciones UNIQUE en la DB
                'email'        => (!empty($_POST['correo'])) ? trim($_POST['correo']) : null, 
                'telefono'     => (!empty($_POST['telefono'])) ? trim($_POST['telefono']) : null,
                'direccion'    => (!empty($_POST['direccion'])) ? trim($_POST['direccion']) : null,
                'contrasena'   => trim($_POST['contrasena'] ?? ''),
                'rol'          => trim($_POST['rol'] ?? ''),
                'especialidad' => (!empty($_POST['especialidad'])) ? trim($_POST['especialidad']) : null
            ];
            
            // Ejecución
            $resultado = $usuarioModel->crearUsuario($datos);
            
            if ($resultado['exito']) {
                echo json_encode(['status' => 'success', 'message' => $resultado['mensaje']]);
            } else {
                echo json_encode(['status' => 'error', 'message' => $resultado['mensaje']]);
            }
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
    }
}

// Fallback por si la acción no coincide
echo json_encode(['status' => 'error', 'msg' => 'Acción no válida o no recibida.']);
exit;
