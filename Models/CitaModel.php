<?php
/**
 * CitaModel.php
 * Modelo para gestión de citas médicas.
 * Maneja agendamiento, disponibilidad horaria, reagendamiento y estadísticas.
 * Usa MySQLi con sentencias preparadas.
 */
class CitaModel
{

    private $conexion;

    /**
     * Franjas horarias disponibles (8:00 AM a 5:00 PM = 9 intervalos de 1 hora)
     */
    public static $FRANJAS_HORARIAS = [
        '08:00:00' => '8:00 AM - 9:00 AM',
        '09:00:00' => '9:00 AM - 10:00 AM',
        '10:00:00' => '10:00 AM - 11:00 AM',
        '11:00:00' => '11:00 AM - 12:00 PM',
        '12:00:00' => '12:00 PM - 1:00 PM',
        '13:00:00' => '1:00 PM - 2:00 PM',
        '14:00:00' => '2:00 PM - 3:00 PM',
        '15:00:00' => '3:00 PM - 4:00 PM',
        '16:00:00' => '4:00 PM - 5:00 PM',
    ];

    public function __construct($conexion)
    {
        $this->conexion = $conexion;
    }

    // ──────────────────────────────────────
    // CREAR CITA
    // ──────────────────────────────────────

    /**
     * Agendar una nueva cita médica.
     * Valida que la franja horaria no esté ocupada.
     * @param array $datos [fecha, hora, id_paciente, id_medico]
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public function crearCita($datos)
    {
        // Validar que la hora sea una franja válida
        if (!array_key_exists($datos['hora'], self::$FRANJAS_HORARIAS)) {
            return ['exito' => false, 'mensaje' => 'Franja horaria no válida.'];
        }

        // Verificar disponibilidad (que no exista cita Confirmada en esa franja)
        if (!$this->estaDisponible($datos['id_medico'], $datos['fecha'], $datos['hora'])) {
            return ['exito' => false, 'mensaje' => 'La franja horaria seleccionada ya está reservada.'];
        }

        $stmt = mysqli_prepare(
            $this->conexion,
            "INSERT INTO citas_programadas (fecha, hora, id_paciente, id_medico) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt,
            'ssii',
            $datos['fecha'],
            $datos['hora'],
            $datos['id_paciente'],
            $datos['id_medico']
        );

        if (mysqli_stmt_execute($stmt)) {
            $id = mysqli_insert_id($this->conexion);
            mysqli_stmt_close($stmt);
            return ['exito' => true, 'mensaje' => 'Cita agendada exitosamente.', 'id' => $id];
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['exito' => false, 'mensaje' => 'Error al agendar cita: ' . $error];
        }
    }

    // ──────────────────────────────────────
    // DISPONIBILIDAD HORARIA
    // ──────────────────────────────────────

    /**
     * Verificar si una franja horaria está disponible
     */
    public function estaDisponible($id_medico, $fecha, $hora)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT COUNT(*) as total FROM citas_programadas
             WHERE id_medico = ? AND fecha = ? AND hora = ? AND estado IN ('Confirmada','Atendida')"
        );
        mysqli_stmt_bind_param($stmt, 'iss', $id_medico, $fecha, $hora);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $fila = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return (int) $fila['total'] === 0;
    }

    /**
     * Obtener la disponibilidad completa de un médico en una fecha.
     * Retorna array con todas las franjas y su estado (disponible/reservada).
     * @param int $id_medico
     * @param string $fecha (YYYY-MM-DD)
     * @return array [['hora' => '08:00:00', 'etiqueta' => '8:00 AM...', 'disponible' => bool], ...]
     */
    public function obtenerDisponibilidad($id_medico, $fecha)
    {
        // Obtener horas ocupadas
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT hora FROM citas_programadas
             WHERE id_medico = ? AND fecha = ? AND estado IN ('Confirmada','Atendida')"
        );
        mysqli_stmt_bind_param($stmt, 'is', $id_medico, $fecha);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        $ocupadas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $ocupadas[] = $fila['hora'];
        }
        mysqli_stmt_close($stmt);

        // Construir tabla de disponibilidad
        $disponibilidad = [];
        foreach (self::$FRANJAS_HORARIAS as $hora => $etiqueta) {
            $disponibilidad[] = [
                'hora' => $hora,
                'etiqueta' => $etiqueta,
                'disponible' => !in_array($hora, $ocupadas)
            ];
        }

        return $disponibilidad;
    }

    // ──────────────────────────────────────
    // LEER CITAS
    // ──────────────────────────────────────

    /**
     * Obtener cita por ID (con datos de paciente y médico)
     */
    public function obtenerCitaPorId($id_cita)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT c.*,
                    p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                    p.cedula AS paciente_cedula, p.telefono AS paciente_telefono,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas_programadas c
             INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             WHERE c.id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_cita);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $cita = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $cita;
    }

    /**
     * Obtener citas de un médico (filtro opcional por estado)
     */
    public function obtenerCitasPorMedico($id_medico, $estado = null)
    {
        if ($estado) {
            $stmt = mysqli_prepare(
                $this->conexion,
                "SELECT c.*,
                        p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                        p.cedula AS paciente_cedula
                 FROM citas_programadas c
                 INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
                 WHERE c.id_medico = ? AND c.estado = ?
                 ORDER BY c.fecha ASC, c.hora ASC"
            );
            mysqli_stmt_bind_param($stmt, 'is', $id_medico, $estado);
        } else {
            $stmt = mysqli_prepare(
                $this->conexion,
                "SELECT c.*,
                        p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                        p.cedula AS paciente_cedula
                 FROM citas_programadas c
                 INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
                 WHERE c.id_medico = ?
                 ORDER BY c.fecha DESC, c.hora ASC"
            );
            mysqli_stmt_bind_param($stmt, 'i', $id_medico);
        }
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $citas;
    }

    /**
     * Obtener citas de un paciente
     */
    public function obtenerCitasPorPaciente($id_paciente)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT c.*,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas_programadas c
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             WHERE c.id_paciente = ?
             ORDER BY c.fecha DESC, c.hora ASC"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_paciente);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $citas;
    }

    /**
     * Obtener citas pendientes o canceladas (para reagendamiento - Admin)
     */
    public function obtenerCitasCanceladas()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT c.*,
                    p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                    p.cedula AS paciente_cedula,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas_programadas c
             INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             WHERE c.estado IN ('Pendiente', 'Cancelada')
             ORDER BY c.fecha DESC"
        );
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        return $citas;
    }

    /**
     * Obtener todas las citas (Admin - vista global)
     */
    public function obtenerTodasLasCitas($limite = 50)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT c.*,
                    p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                    p.cedula AS paciente_cedula,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas_programadas c
             INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             ORDER BY c.fecha DESC, c.hora ASC
             LIMIT ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $limite);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $citas;
    }

    // ──────────────────────────────────────
    // ACTUALIZAR CITAS
    // ──────────────────────────────────────

    /**
     * Cambiar el estado de una cita
     */
    public function actualizarEstado($id_cita, $estado)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "UPDATE citas_programadas SET estado = ? WHERE id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'si', $estado, $id_cita);
        $resultado = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $resultado;
    }

    /**
     * Cancelar una cita (cambiar estado a 'Cancelada')
     */
    public function cancelarCita($id_cita)
    {
        return $this->actualizarEstado($id_cita, 'Cancelada');
    }

    /**
     * Reagendar una cita cancelada o pendiente (nueva fecha/hora, vuelve a 'Confirmada')
     */
    public function reagendarCita($id_cita, $nueva_fecha, $nueva_hora, $id_medico = null)
    {
        // Obtener la cita original
        $cita = $this->obtenerCitaPorId($id_cita);
        if (!$cita || !in_array($cita['estado'], ['Confirmada', 'Cancelada', 'Pendiente'], true)) {
            return ['exito' => false, 'mensaje' => 'Solo se pueden reagendar citas confirmadas, pendientes o canceladas.'];
        }

        $medico_id = $id_medico ?: $cita['id_medico'];

        // Verificar disponibilidad en la nueva franja
        if (!$this->estaDisponible($medico_id, $nueva_fecha, $nueva_hora)) {
            return ['exito' => false, 'mensaje' => 'La nueva franja horaria no está disponible.'];
        }

        $stmt = mysqli_prepare(
            $this->conexion,
            "UPDATE citas_programadas SET fecha = ?, hora = ?, estado = 'Pendiente', id_medico = ? WHERE id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ssii', $nueva_fecha, $nueva_hora, $medico_id, $id_cita);

        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            error_log("CitaModel::reagendarCita fallo [id_cita={$id_cita}]: " . $error);
            mysqli_stmt_close($stmt);
            return ['exito' => false, 'mensaje' => 'Error al reagendar la cita: ' . $error];
        }

        $filas_afectadas = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($filas_afectadas === 0) {
            $mensaje = 'No se actualizó ninguna fila. Verifique que el ID de la cita sea correcto y que la nueva fecha/hora sean diferentes.';
            error_log("CitaModel::reagendarCita sin filas afectadas [id_cita={$id_cita}]. Datos: fecha={$nueva_fecha}, hora={$nueva_hora}, medico_id={$medico_id}");
            return ['exito' => false, 'mensaje' => $mensaje];
        }

        return ['exito' => true, 'mensaje' => 'Cita reagendada exitosamente.'];
    }

    // ──────────────────────────────────────
    // ESTADÍSTICAS (para reportes)
    // ──────────────────────────────────────

    /**
     * Contar citas por estado
     */
    public function contarPorEstado()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT estado, COUNT(*) as total FROM citas_programadas GROUP BY estado"
        );
        $conteo = ['Confirmada' => 0, 'Atendida' => 0, 'Cancelada' => 0];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $conteo[$fila['estado']] = (int) $fila['total'];
        }
        return $conteo;
    }

    /**
     * Contar citas por médico
     */
    public function contarPorMedico()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT m.nombres AS nombre, m.apellidos AS apellido, m.especialidad, COUNT(c.id_cita) as total
             FROM citas_programadas c
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             GROUP BY c.id_medico
             ORDER BY total DESC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }

    /**
     * Contar citas por mes (últimos 6 meses)
     */
    public function contarPorMes()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT DATE_FORMAT(fecha, '%Y-%m') as mes,
                    DATE_FORMAT(fecha, '%M %Y') as mes_nombre,
                    COUNT(*) as total
             FROM citas_programadas
             WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mes
             ORDER BY mes ASC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }

    /**
     * Contar citas por mes y estado
     */
    public function contarPorMesEstado()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT DATE_FORMAT(fecha, '%Y-%m') as mes, estado, COUNT(*) as total
             FROM citas_programadas
             WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mes, estado
             ORDER BY mes ASC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }

    /**
     * Total de citas en el sistema
     */
    public function contarTotal()
    {
        $resultado = mysqli_query($this->conexion, "SELECT COUNT(*) as total FROM citas_programadas");
        $fila = mysqli_fetch_assoc($resultado);
        return (int) $fila['total'];
    }

    /**
     * Citas del día actual
     */
    public function citasDeHoy()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT c.*,
                    p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido
             FROM citas_programadas c
             INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             WHERE c.fecha = CURDATE() AND c.estado = 'Confirmada'
             ORDER BY c.hora ASC"
        );
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        return $citas;
    }
}
?>