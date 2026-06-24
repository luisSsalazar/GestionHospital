<?php
/**
 * UsuarioModel.php
 * Modelo para gestión de usuarios del sistema hospitalario.
 * Maneja autenticación, CRUD y consultas de usuarios.
 * Usa MySQLi con sentencias preparadas.
 */
class UsuarioModel {

    private $conexion;

    /**
     * Constructor: recibe la conexión MySQLi
     */
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }

    // ──────────────────────────────────────
    // AUTENTICACIÓN
    // ──────────────────────────────────────

    /**
     * Autenticar usuario por username y contraseña (SHA-256)
     * @param string $username
     * @param string $contrasena (texto plano, se hashea internamente)
     * @return array|false Datos del usuario o false si falla
     */
    public function login($username, $contrasena) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT l.id_login, l.username, l.contrasena, l.rol, l.email, l.direccion, l.id_paciente, l.id_medico,
                    COALESCE(p.nombres, m.nombres, 'Administrador') AS nombres,
                    COALESCE(p.apellidos, m.apellidos, 'Sistema') AS apellidos,
                    m.especialidad
             FROM usuarios_login l
             LEFT JOIN pacientes p ON l.id_paciente = p.id_paciente
             LEFT JOIN medicos m ON l.id_medico = m.id_medico
             WHERE l.username = ? AND l.estado = 1"
        );
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        // Validar contraseña aplicando SHA-256
        if ($usuario) {
            $hash_ingresado = hash('sha256', $contrasena);
            if ($hash_ingresado === $usuario['contrasena']) {
                unset($usuario['contrasena']); // Por seguridad no devolvemos el hash
                return $usuario;
            }
        }
        
        return false;
    }

    // ──────────────────────────────────────
    // CREAR USUARIO
    // ──────────────────────────────────────

    /**
     * Crear un nuevo usuario (Paciente o Médico)
     * @param array $datos [cedula, nombre, apellido, email, telefono, direccion, contrasena, rol, especialidad]
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public function crearUsuario($datos) {
        // Verificar si el username/cedula ya existe
        if ($this->obtenerUsuarioPorCedula($datos['cedula'])) {
            return ['exito' => false, 'mensaje' => 'La cédula/username ya está registrada en el sistema.', 'id' => null];
        }

        $hash = hash('sha256', $datos['contrasena']);
        $especialidad = isset($datos['especialidad']) ? $datos['especialidad'] : null;

        mysqli_begin_transaction($this->conexion);

        try {
            $id_paciente = null;
            $id_medico = null;

            if ($datos['rol'] === 'Paciente') {
                $stmt = mysqli_prepare($this->conexion,
                    "INSERT INTO pacientes (cedula, nombres, apellidos, telefono) VALUES (?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, 'ssss', $datos['cedula'], $datos['nombre'], $datos['apellido'], $datos['telefono']);
                mysqli_stmt_execute($stmt);
                $id_paciente = mysqli_insert_id($this->conexion);
                mysqli_stmt_close($stmt);
            } elseif ($datos['rol'] === 'Medico') {
                $stmt = mysqli_prepare($this->conexion,
                    "INSERT INTO medicos (nombres, apellidos, especialidad) VALUES (?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, 'sss', $datos['nombre'], $datos['apellido'], $especialidad);
                mysqli_stmt_execute($stmt);
                $id_medico = mysqli_insert_id($this->conexion);
                mysqli_stmt_close($stmt);
            }

            $stmt2 = mysqli_prepare($this->conexion,
                "INSERT INTO usuarios_login (username, contrasena, rol, email, direccion, id_paciente, id_medico)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt2, 'sssssii',
                $datos['cedula'],
                $hash,
                $datos['rol'],
                $datos['email'],
                $datos['direccion'],
                $id_paciente,
                $id_medico
            );
            mysqli_stmt_execute($stmt2);
            $id_login = mysqli_insert_id($this->conexion);
            mysqli_stmt_close($stmt2);

            mysqli_commit($this->conexion);
            return ['exito' => true, 'mensaje' => 'Usuario creado exitosamente.', 'id' => $id_login];
        } catch (Exception $e) {
            mysqli_rollback($this->conexion);
            return ['exito' => false, 'mensaje' => 'Error al crear usuario: ' . $e->getMessage(), 'id' => null];
        }
    }

    // ──────────────────────────────────────
    // LEER USUARIOS
    // ──────────────────────────────────────

    /**
     * Obtener usuario por ID
     */
    public function obtenerUsuarioPorId($id) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT l.id_login as id_usuario, l.username as cedula, l.rol, l.email, l.direccion, l.estado, l.fecha_registro,
                    COALESCE(p.nombres, m.nombres, 'Administrador') AS nombre,
                    COALESCE(p.apellidos, m.apellidos, 'Sistema') AS apellido,
                    p.telefono, m.especialidad
             FROM usuarios_login l
             LEFT JOIN pacientes p ON l.id_paciente = p.id_paciente
             LEFT JOIN medicos m ON l.id_medico = m.id_medico
             WHERE l.id_login = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $usuario;
    }

    /**
     * Obtener usuario por cédula (username)
     */
    public function obtenerUsuarioPorCedula($cedula) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT l.id_login as id_usuario, l.username as cedula, l.rol, l.email, l.direccion, l.estado, l.fecha_registro,
                    COALESCE(p.nombres, m.nombres, 'Administrador') AS nombre,
                    COALESCE(p.apellidos, m.apellidos, 'Sistema') AS apellido,
                    p.telefono, m.especialidad
             FROM usuarios_login l
             LEFT JOIN pacientes p ON l.id_paciente = p.id_paciente
             LEFT JOIN medicos m ON l.id_medico = m.id_medico
             WHERE l.username = ?"
        );
        mysqli_stmt_bind_param($stmt, 's', $cedula);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $usuario;
    }

    /**
     * Listar usuarios filtrados por rol (opcional)
     * @param string|null $rol  Filtrar por rol: 'Medico', 'Paciente', 'Administrador'
     * @return array Lista de usuarios
     */
    public function obtenerUsuarios($rol = null) {
        $sql = "SELECT l.id_login as id_usuario, l.username as cedula, l.rol, l.email, l.direccion, l.estado, l.fecha_registro,
                       l.id_paciente, l.id_medico,
                       COALESCE(p.nombres, m.nombres, 'Administrador') AS nombre,
                       COALESCE(p.apellidos, m.apellidos, 'Sistema') AS apellido,
                       p.telefono, m.especialidad
                FROM usuarios_login l
                LEFT JOIN pacientes p ON l.id_paciente = p.id_paciente
                LEFT JOIN medicos m ON l.id_medico = m.id_medico";
        
        if ($rol) {
            $sql .= " WHERE l.rol = ? ORDER BY l.fecha_registro DESC";
            $stmt = mysqli_prepare($this->conexion, $sql);
            mysqli_stmt_bind_param($stmt, 's', $rol);
        } else {
            $sql .= " ORDER BY l.fecha_registro DESC";
            $stmt = mysqli_prepare($this->conexion, $sql);
        }
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuarios = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $usuarios[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $usuarios;
    }

    /**
     * Obtener lista de médicos activos
     */
    public function obtenerMedicos() {
        return $this->obtenerUsuariosActivos('Medico');
    }

    /**
     * Obtener lista de pacientes activos
     */
    public function obtenerPacientes() {
        return $this->obtenerUsuariosActivos('Paciente');
    }

    /**
     * Obtener paciente por ID clínico (id_paciente)
     */
    public function obtenerPacientePorId($id_paciente) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT l.id_login as id_usuario, l.username as cedula, l.rol, l.email, l.direccion, l.estado, l.fecha_registro,
                    l.id_paciente, l.id_medico,
                    COALESCE(p.nombres, m.nombres, 'Administrador') AS nombre,
                    COALESCE(p.apellidos, m.apellidos, 'Sistema') AS apellido,
                    p.telefono, m.especialidad
             FROM usuarios_login l
             LEFT JOIN pacientes p ON l.id_paciente = p.id_paciente
             LEFT JOIN medicos m ON l.id_medico = m.id_medico
             WHERE l.id_paciente = ? AND l.rol = 'Paciente'"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_paciente);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $paciente = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $paciente;
    }

    /**
     * Obtener usuarios activos por rol
     */
    private function obtenerUsuariosActivos($rol) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT l.id_login as id_usuario, l.username as cedula, l.rol, l.email, l.direccion, l.estado, l.fecha_registro,
                    l.id_paciente, l.id_medico,
                    COALESCE(p.nombres, m.nombres) AS nombre,
                    COALESCE(p.apellidos, m.apellidos) AS apellido,
                    p.telefono, m.especialidad
             FROM usuarios_login l
             LEFT JOIN pacientes p ON l.id_paciente = p.id_paciente
             LEFT JOIN medicos m ON l.id_medico = m.id_medico
             WHERE l.rol = ? AND l.estado = 1 ORDER BY apellido ASC"
        );
        mysqli_stmt_bind_param($stmt, 's', $rol);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuarios = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $usuarios[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $usuarios;
    }

    // ──────────────────────────────────────
    // ACTUALIZAR USUARIO
    // ──────────────────────────────────────

    /**
     * Actualizar datos de un usuario
     * @param int $id
     * @param array $datos [rol, nombre, apellido, email, telefono, contrasena, id_paciente, id_medico]
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public function actualizarUsuario($id, $datos) {
        $usuarioExistente = $this->obtenerUsuarioPorId($id);
        if (!$usuarioExistente) {
            return ['exito' => false, 'mensaje' => 'Usuario no encontrado.'];
        }

        if (!in_array($datos['rol'], ['Paciente', 'Medico'], true)) {
            return ['exito' => false, 'mensaje' => 'Solo se pueden actualizar pacientes o médicos.'];
        }

        mysqli_begin_transaction($this->conexion);

        try {
            if ($datos['rol'] === 'Paciente') {
                if (empty($datos['id_paciente']) || $datos['id_paciente'] <= 0) {
                    throw new Exception('ID de paciente inválido.');
                }

                $stmt = mysqli_prepare($this->conexion,
                    "UPDATE pacientes SET nombres = ?, apellidos = ?, telefono = ? WHERE id_paciente = ?"
                );
                mysqli_stmt_bind_param($stmt, 'sssi', $datos['nombre'], $datos['apellido'], $datos['telefono'], $datos['id_paciente']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                if (empty($datos['id_medico']) || $datos['id_medico'] <= 0) {
                    throw new Exception('ID de médico inválido.');
                }

                $stmt = mysqli_prepare($this->conexion,
                    "UPDATE medicos SET nombres = ?, apellidos = ? WHERE id_medico = ?"
                );
                mysqli_stmt_bind_param($stmt, 'ssi', $datos['nombre'], $datos['apellido'], $datos['id_medico']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }

            if (!empty($datos['contrasena'])) {
                $hash = hash('sha256', $datos['contrasena']);
                $stmt2 = mysqli_prepare($this->conexion,
                    "UPDATE usuarios_login SET contrasena = ?, email = ? WHERE id_login = ?"
                );
                mysqli_stmt_bind_param($stmt2, 'ssi', $hash, $datos['email'], $id);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);
            } else {
                $stmt2 = mysqli_prepare($this->conexion,
                    "UPDATE usuarios_login SET email = ? WHERE id_login = ?"
                );
                mysqli_stmt_bind_param($stmt2, 'si', $datos['email'], $id);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);
            }

            mysqli_commit($this->conexion);
            return ['exito' => true, 'mensaje' => 'Usuario actualizado correctamente.'];
        } catch (Exception $e) {
            mysqli_rollback($this->conexion);
            return ['exito' => false, 'mensaje' => 'Error al actualizar usuario: ' . $e->getMessage()];
        }
    }

    /**
     * Desactivar/Activar un usuario (soft delete)
     */
    public function cambiarEstado($id, $estado) {
        $stmt = mysqli_prepare($this->conexion,
            "UPDATE usuarios_login SET estado = ? WHERE id_login = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $estado, $id);
        $resultado = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $resultado;
    }

    // ──────────────────────────────────────
    // ESTADÍSTICAS
    // ──────────────────────────────────────

    /**
     * Contar usuarios por rol
     * @return array ['Administrador' => n, 'Medico' => n, 'Paciente' => n]
     */
    public function contarPorRol() {
        $resultado = mysqli_query($this->conexion,
            "SELECT rol, COUNT(*) as total FROM usuarios_login WHERE estado = 1 GROUP BY rol"
        );
        $conteo = ['Administrador' => 0, 'Medico' => 0, 'Paciente' => 0];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $conteo[$fila['rol']] = (int)$fila['total'];
        }
        return $conteo;
    }

    /**
     * Contar total de usuarios activos
     */
    public function contarActivos() {
        $resultado = mysqli_query($this->conexion,
            "SELECT COUNT(*) as total FROM usuarios_login WHERE estado = 1"
        );
        $fila = mysqli_fetch_assoc($resultado);
        return (int)$fila['total'];
    }
}
?>
