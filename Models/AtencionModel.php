<?php
/**
 * AtencionModel.php
 * Modelo para gestión de atenciones médicas (diagnóstico + receta).
 * Separa la atención de la cita: una cita genera una atención al ser atendida.
 * Usa MySQLi con sentencias preparadas.
 */
class AtencionModel {

    private $conexion;

    public function __construct($conexion) {
        $this->conexion = $conexion;
    }

    // ──────────────────────────────────────
    // CREAR ATENCIÓN
    // ──────────────────────────────────────

    /**
     * Registrar una atención médica (diagnóstico + receta).
     * Cambia automáticamente el estado de la cita a 'Atendida'.
     * @param array $datos [id_cita, diagnostico, receta_medica]
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public function crearAtencion($datos) {
        // Verificar que la cita exista y esté confirmada
        $stmt = mysqli_prepare($this->conexion,
            "SELECT estado, id_paciente, id_medico FROM citas_programadas WHERE id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $datos['id_cita']);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $cita = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!$cita) {
            return ['exito' => false, 'mensaje' => 'La cita no existe.'];
        }
        if ($cita['estado'] !== 'Confirmada') {
            return ['exito' => false, 'mensaje' => 'Solo se pueden atender citas con estado Confirmada.'];
        }

        // Verificar si ya existe una consulta para esta fecha/paciente/medico
        // Como ya no hay id_cita en consultas, nos basamos en el estado de la cita.
        // Asumimos que si la cita estaba confirmada, no ha sido atendida.

        // Iniciar transacción
        mysqli_begin_transaction($this->conexion);

        try {
            // 1. Insertar la consulta
            $fecha_actual = date('Y-m-d');
            $stmt = mysqli_prepare($this->conexion,
                "INSERT INTO consultas (fecha_consulta, diagnostico, id_paciente, id_medico) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, 'ssii',
                $fecha_actual,
                $datos['diagnostico'],
                $cita['id_paciente'],
                $cita['id_medico']
            );
            mysqli_stmt_execute($stmt);
            $id_consulta = mysqli_insert_id($this->conexion);
            mysqli_stmt_close($stmt);

            // 2. Insertar la receta médica
            $stmt = mysqli_prepare($this->conexion,
                "INSERT INTO recetas_medicas (id_consulta, detalle_receta) VALUES (?, ?)"
            );
            mysqli_stmt_bind_param($stmt, 'is',
                $id_consulta,
                $datos['receta_medica']
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // 3. Cambiar estado de la cita a 'Atendida'
            $stmt = mysqli_prepare($this->conexion,
                "UPDATE citas_programadas SET estado = 'Atendida' WHERE id_cita = ?"
            );
            mysqli_stmt_bind_param($stmt, 'i', $datos['id_cita']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Confirmar transacción
            mysqli_commit($this->conexion);

            return [
                'exito' => true,
                'mensaje' => 'Atención médica registrada exitosamente. Cita marcada como Atendida.',
                'id' => $id_consulta
            ];
        } catch (Exception $e) {
            mysqli_rollback($this->conexion);
            return ['exito' => false, 'mensaje' => 'Error en la transacción: ' . $e->getMessage()];
        }
    }

    // ──────────────────────────────────────
    // LEER ATENCIONES
    // ──────────────────────────────────────

    /**
     * Obtener atención por ID de cita
     */
    public function obtenerAtencionPorCita($id_cita) {
        // En el nuevo esquema, no hay id_cita en consultas. Podemos buscar por fecha y paciente y medico,
        // o simplificar si este método se usaba para la vista de ficha de cita.
        // Modificado para recibir la información de la cita y hacer un join por esos datos
        $stmt = mysqli_prepare($this->conexion,
            "SELECT c.id_consulta as id_atencion, c.diagnostico, r.detalle_receta as receta_medica,
                    cp.fecha, cp.hora, cp.id_paciente, cp.id_medico,
                    p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                    p.cedula AS paciente_cedula,
                    p.telefono AS paciente_telefono,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas_programadas cp
             INNER JOIN consultas c ON c.id_paciente = cp.id_paciente AND c.id_medico = cp.id_medico AND c.fecha_consulta = cp.fecha
             LEFT JOIN recetas_medicas r ON r.id_consulta = c.id_consulta
             INNER JOIN pacientes p ON cp.id_paciente = p.id_paciente
             INNER JOIN medicos m ON cp.id_medico = m.id_medico
             WHERE cp.id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_cita);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atencion = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $atencion;
    }

    /**
     * Obtener atención por ID de atención (ahora ID de consulta)
     */
    public function obtenerAtencionPorId($id_consulta) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT c.id_consulta as id_atencion, c.diagnostico, r.detalle_receta as receta_medica,
                    c.fecha_consulta as fecha, '00:00:00' as hora, c.id_paciente, c.id_medico,
                    p.nombres AS paciente_nombre, p.apellidos AS paciente_apellido,
                    p.cedula AS paciente_cedula,
                    p.telefono AS paciente_telefono,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM consultas c
             LEFT JOIN recetas_medicas r ON r.id_consulta = c.id_consulta
             INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             WHERE c.id_consulta = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_consulta);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atencion = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $atencion;
    }

    /**
     * Obtener historial de un paciente (TODAS sus atenciones - Para vista Paciente)
     * @param int $id_paciente
     * @return array Lista de atenciones con datos de cita y médico
     */
    public function obtenerHistorialPaciente($id_paciente) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT c.id_consulta as id_atencion, c.diagnostico, r.detalle_receta as receta_medica,
                    c.fecha_consulta as fecha, '00:00:00' as hora,
                    m.nombres AS medico_nombre, m.apellidos AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM consultas c
             LEFT JOIN recetas_medicas r ON r.id_consulta = c.id_consulta
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             WHERE c.id_paciente = ?
             ORDER BY c.fecha_consulta DESC"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_paciente);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atenciones = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $atenciones[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $atenciones;
    }

    /**
     * Obtener historial de un paciente con un médico específico
     * (Para vista Médico: solo ve atenciones que ÉL realizó)
     * @param int $id_paciente
     * @param int $id_medico
     * @return array Lista de atenciones filtradas por médico
     */
    public function obtenerHistorialPacientePorMedico($id_paciente, $id_medico) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT c.id_consulta as id_atencion, c.diagnostico, r.detalle_receta as receta_medica,
                    c.fecha_consulta as fecha, '00:00:00' as hora
             FROM consultas c
             LEFT JOIN recetas_medicas r ON r.id_consulta = c.id_consulta
             WHERE c.id_paciente = ? AND c.id_medico = ?
             ORDER BY c.fecha_consulta DESC"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $id_paciente, $id_medico);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atenciones = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $atenciones[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $atenciones;
    }

    // ──────────────────────────────────────
    // ESTADÍSTICAS
    // ──────────────────────────────────────

    /**
     * Contar total de atenciones realizadas
     */
    public function contarTotal() {
        $resultado = mysqli_query($this->conexion,
            "SELECT COUNT(*) as total FROM consultas"
        );
        $fila = mysqli_fetch_assoc($resultado);
        return (int)$fila['total'];
    }

    /**
     * Atenciones por médico (para estadísticas)
     */
    public function contarPorMedico() {
        $resultado = mysqli_query($this->conexion,
            "SELECT m.nombres AS nombre, m.apellidos AS apellido, m.especialidad, COUNT(c.id_consulta) as total
             FROM consultas c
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
}
?>
