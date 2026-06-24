<?php
// Models/MInsertar.php

class MInsertar {
    private $conexion;

    public function __construct($conexion) {
        $this->conexion = $conexion;
    }

    public function insertarUsuario($datos) {
        // Validación de servidor requerida
        if (empty($datos['cedula']) || empty($datos['nombre']) || empty($datos['apellido']) || empty($datos['contrasena'])) {
            return ['status' => 'error', 'msg' => 'Faltan campos obligatorios.'];
        }

        $hash = hash('sha256', $datos['contrasena']);
        $especialidad = ($datos['rol'] === 'Medico') ? $datos['especialidad'] : null;

        $sql = "INSERT INTO usuarios (cedula, nombre, apellido, email, telefono, direccion, contrasena, rol, especialidad)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
        $stmt = mysqli_prepare($this->conexion, $sql);
        
        if (!$stmt) {
            // Depuración de error en la preparación SQL
            return ['status' => 'error', 'msg' => 'Error en la preparación SQL: ' . mysqli_error($this->conexion)];
        }

        // Se ligan exactamente 9 parámetros (sssssssss)
        mysqli_stmt_bind_param($stmt, 'sssssssss',
            $datos['cedula'],
            $datos['nombre'],
            $datos['apellido'],
            $datos['correo'],
            $datos['telefono'],
            $datos['direccion'],
            $hash,
            $datos['rol'],
            $especialidad
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return ['status' => 'success', 'msg' => 'Usuario registrado exitosamente'];
        } else {
            // CAPTURA DE ERRORES SQL (CRÍTICO)
            // Aquí atrapará errores como "Duplicate entry '1122334455' for key 'cedula'"
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['status' => 'error', 'msg' => 'Fallo en la inserción SQL: ' . $error];
        }
    }
}
