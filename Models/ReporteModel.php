<?php
/**
 * ReporteModel.php
 * Modelo para generación de reportes estadísticos y PDF.
 * Usa FPDF para exportar fichas de citas y reportes administrativos.
 * Usa MySQLi con sentencias preparadas.
 */

class ReporteModel {

    private $conexion;

    public function __construct($conexion) {
        $this->conexion = $conexion;
    }

    // ──────────────────────────────────────
    // ESTADÍSTICAS GLOBALES (Admin Dashboard)
    // ──────────────────────────────────────

    /**
     * Obtener estadísticas globales del sistema
     */
    public function obtenerEstadisticasGlobales() {
        $stats = [];

        // Total usuarios por rol
        $resultado = mysqli_query($this->conexion,
            "SELECT rol, COUNT(*) as total FROM usuarios_login WHERE estado = 1 GROUP BY rol"
        );
        $stats['usuarios'] = ['Administrador' => 0, 'Medico' => 0, 'Paciente' => 0];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $stats['usuarios'][$fila['rol']] = (int)$fila['total'];
        }

        // Total citas por estado
        $resultado = mysqli_query($this->conexion,
            "SELECT estado, COUNT(*) as total FROM citas_programadas GROUP BY estado"
        );
        $stats['citas'] = ['Confirmada' => 0, 'Atendida' => 0, 'Cancelada' => 0];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $stats['citas'][$fila['estado']] = (int)$fila['total'];
        }

        // Total atenciones
        $resultado = mysqli_query($this->conexion,
            "SELECT COUNT(*) as total FROM consultas"
        );
        $fila = mysqli_fetch_assoc($resultado);
        $stats['total_atenciones'] = (int)$fila['total'];

        // Citas de hoy
        $resultado = mysqli_query($this->conexion,
            "SELECT COUNT(*) as total FROM citas_programadas WHERE fecha = CURDATE()"
        );
        $fila = mysqli_fetch_assoc($resultado);
        $stats['citas_hoy'] = (int)$fila['total'];

        return $stats;
    }

    /**
     * Datos para gráfico: Citas por mes (últimos 6 meses)
     */
    public function citasPorMes() {
        $resultado = mysqli_query($this->conexion,
            "SELECT DATE_FORMAT(fecha, '%Y-%m') as mes,
                    DATE_FORMAT(fecha, '%b %Y') as etiqueta,
                    SUM(CASE WHEN estado = 'Confirmada' THEN 1 ELSE 0 END) as confirmadas,
                    SUM(CASE WHEN estado = 'Atendida' THEN 1 ELSE 0 END) as atendidas,
                    SUM(CASE WHEN estado = 'Cancelada' THEN 1 ELSE 0 END) as canceladas,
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
     * Datos para gráfico: Citas por médico
     */
    public function citasPorMedico() {
        $resultado = mysqli_query($this->conexion,
            "SELECT CONCAT(m.nombres, ' ', m.apellidos) as medico,
                    m.especialidad,
                    COUNT(c.id_cita) as total_citas,
                    SUM(CASE WHEN c.estado = 'Atendida' THEN 1 ELSE 0 END) as atendidas,
                    SUM(CASE WHEN c.estado = 'Confirmada' THEN 1 ELSE 0 END) as pendientes
             FROM medicos m
             LEFT JOIN citas_programadas c ON m.id_medico = c.id_medico
             GROUP BY m.id_medico
             ORDER BY total_citas DESC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }

    /**
     * Datos para gráfico: Distribución de especialidades
     */
    public function distribucionEspecialidades() {
        $resultado = mysqli_query($this->conexion,
            "SELECT m.especialidad, COUNT(c.id_cita) as total
             FROM citas_programadas c
             INNER JOIN medicos m ON c.id_medico = m.id_medico
             GROUP BY m.especialidad
             ORDER BY total DESC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }

    // ──────────────────────────────────────
    // GENERACIÓN PDF - Ficha de Cita (Paciente)
    // ──────────────────────────────────────

    /**
     * Generar PDF de ficha de consulta + receta
     * @param array $atencion Datos completos de la atención (del AtencionModel)
     */
    public function generarFichaCitaPDF($atencion) {
        require_once __DIR__ . '/../fpdf182/fpdf.php';

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 20);

        // ── Encabezado ──
        $pdf->SetFillColor(15, 118, 110); // color-primario
        $pdf->Rect(0, 0, 210, 40, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell(0, 15, utf8_decode('Sistema de Gestión Hospitalaria'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 8, utf8_decode('Ficha de Consulta Médica'), 0, 1, 'C');
        $pdf->Ln(20);

        // ── Datos del Paciente ──
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 8, utf8_decode('Datos del Paciente'), 0, 1, 'L');
        $pdf->SetDrawColor(15, 118, 110);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);

        $pdf->SetTextColor(30, 41, 59); // color-texto
        $pdf->SetFont('Arial', '', 10);

        $this->pdfCampo($pdf, 'Paciente:', $atencion['paciente_nombre'] . ' ' . $atencion['paciente_apellido']);
        $this->pdfCampo($pdf, utf8_decode('Cédula:'), $atencion['paciente_cedula']);
        if (!empty($atencion['paciente_email'])) {
            $this->pdfCampo($pdf, 'Email:', $atencion['paciente_email']);
        }
        if (!empty($atencion['paciente_telefono'])) {
            $this->pdfCampo($pdf, utf8_decode('Teléfono:'), $atencion['paciente_telefono']);
        }
        $pdf->Ln(6);

        // ── Datos de la Cita ──
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 8, utf8_decode('Datos de la Consulta'), 0, 1, 'L');
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 10);

        $this->pdfCampo($pdf, 'Fecha:', date('d/m/Y', strtotime($atencion['fecha'])));
        $this->pdfCampo($pdf, 'Hora:', date('h:i A', strtotime($atencion['hora'])));
        $this->pdfCampo($pdf, utf8_decode('Médico:'), 'Dr(a). ' . $atencion['medico_nombre'] . ' ' . $atencion['medico_apellido']);
        $this->pdfCampo($pdf, 'Especialidad:', utf8_decode($atencion['medico_especialidad']));
        $pdf->Ln(6);

        // ── Diagnóstico ──
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 8, utf8_decode('Diagnóstico'), 0, 1, 'L');
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 6, utf8_decode($atencion['diagnostico']), 0, 'L');
        $pdf->Ln(6);

        // ── Receta Médica ──
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 8, utf8_decode('Receta Médica'), 0, 1, 'L');
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 6, utf8_decode($atencion['receta_medica']), 0, 'L');
        $pdf->Ln(10);

        // ── Pie de página ──
        $pdf->SetY(-30);
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 5, utf8_decode('Documento generado el ' . date('d/m/Y H:i:s')), 0, 1, 'C');
        $pdf->Cell(0, 5, utf8_decode('Sistema de Gestión Hospitalaria - Todos los derechos reservados'), 0, 1, 'C');

        // Limpiar cualquier buffer de salida existente antes de enviar el PDF
        if (ob_get_length()) {
            ob_end_clean();
        }

        // Enviar PDF al navegador
        $pdf->Output('I', 'Ficha_Cita_' . ($atencion['id_atencion'] ?? 'consulta') . '.pdf');
    }

    /**
     * Helper: Escribir campo clave-valor en PDF
     */
    private function pdfCampo($pdf, $label, $valor) {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(40, 6, $label, 0, 0, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(0, 6, $valor, 0, 1, 'L');
    }

    // ──────────────────────────────────────
    // REPORTE ADMINISTRATIVO PDF
    // ──────────────────────────────────────

    /**
     * Generar reporte PDF con estadísticas globales (Admin)
     * @param array $stats Estadísticas del sistema
     * @param array $citasMes Datos mensuales
     * @param array $citasMedico Datos por médico
     */
    public function generarReporteAdminPDF($stats, $citasMes, $citasMedico) {
        require_once __DIR__ . '/../fpdf182/fpdf.php';

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 20);

        // ── Encabezado ──
        $pdf->SetFillColor(15, 118, 110);
        $pdf->Rect(0, 0, 210, 40, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell(0, 15, utf8_decode('Reporte Gerencial'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 8, utf8_decode('Sistema de Gestión Hospitalaria - ' . date('d/m/Y')), 0, 1, 'C');
        $pdf->Ln(20);

        // ── Resumen General ──
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, utf8_decode('Resumen General'), 0, 1);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 10);

        $totalCitas = $stats['citas']['Confirmada'] + $stats['citas']['Atendida'] + $stats['citas']['Cancelada'];
        $this->pdfCampo($pdf, utf8_decode('Médicos activos:'), $stats['usuarios']['Medico']);
        $this->pdfCampo($pdf, 'Pacientes registrados:', $stats['usuarios']['Paciente']);
        $this->pdfCampo($pdf, 'Total de citas:', $totalCitas);
        $this->pdfCampo($pdf, 'Citas confirmadas:', $stats['citas']['Confirmada']);
        $this->pdfCampo($pdf, 'Citas atendidas:', $stats['citas']['Atendida']);
        $this->pdfCampo($pdf, 'Citas canceladas:', $stats['citas']['Cancelada']);
        $this->pdfCampo($pdf, 'Total atenciones:', $stats['total_atenciones']);
        $pdf->Ln(6);

        // ── Tabla: Citas por Médico ──
        if (!empty($citasMedico)) {
            $pdf->SetTextColor(15, 118, 110);
            $pdf->SetFont('Arial', 'B', 14);
            $pdf->Cell(0, 10, utf8_decode('Citas por Médico'), 0, 1);
            $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
            $pdf->Ln(4);

            // Encabezado tabla
            $pdf->SetFillColor(15, 118, 110);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(60, 8, utf8_decode('Médico'), 1, 0, 'C', true);
            $pdf->Cell(45, 8, 'Especialidad', 1, 0, 'C', true);
            $pdf->Cell(30, 8, 'Total Citas', 1, 0, 'C', true);
            $pdf->Cell(30, 8, 'Atendidas', 1, 0, 'C', true);
            $pdf->Cell(25, 8, 'Pendientes', 1, 1, 'C', true);

            // Filas
            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetFont('Arial', '', 9);
            $fill = false;
            foreach ($citasMedico as $cm) {
                $pdf->SetFillColor(248, 250, 252);
                $pdf->Cell(60, 7, utf8_decode($cm['medico']), 1, 0, 'L', $fill);
                $pdf->Cell(45, 7, utf8_decode($cm['especialidad']), 1, 0, 'L', $fill);
                $pdf->Cell(30, 7, $cm['total_citas'], 1, 0, 'C', $fill);
                $pdf->Cell(30, 7, $cm['atendidas'], 1, 0, 'C', $fill);
                $pdf->Cell(25, 7, $cm['pendientes'], 1, 1, 'C', $fill);
                $fill = !$fill;
            }
        }

        $pdf->Ln(8);

        // ── Tabla: Citas por Mes ──
        if (!empty($citasMes)) {
            $pdf->SetTextColor(15, 118, 110);
            $pdf->SetFont('Arial', 'B', 14);
            $pdf->Cell(0, 10, utf8_decode('Citas por Mes (Últimos 6 meses)'), 0, 1);
            $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
            $pdf->Ln(4);

            $pdf->SetFillColor(15, 118, 110);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(50, 8, 'Mes', 1, 0, 'C', true);
            $pdf->Cell(35, 8, 'Confirmadas', 1, 0, 'C', true);
            $pdf->Cell(35, 8, 'Atendidas', 1, 0, 'C', true);
            $pdf->Cell(35, 8, 'Canceladas', 1, 0, 'C', true);
            $pdf->Cell(35, 8, 'Total', 1, 1, 'C', true);

            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetFont('Arial', '', 9);
            $fill = false;
            foreach ($citasMes as $cm) {
                $pdf->SetFillColor(248, 250, 252);
                $pdf->Cell(50, 7, utf8_decode($cm['etiqueta']), 1, 0, 'L', $fill);
                $pdf->Cell(35, 7, $cm['confirmadas'], 1, 0, 'C', $fill);
                $pdf->Cell(35, 7, $cm['atendidas'], 1, 0, 'C', $fill);
                $pdf->Cell(35, 7, $cm['canceladas'], 1, 0, 'C', $fill);
                $pdf->Cell(35, 7, $cm['total'], 1, 1, 'C', $fill);
                $fill = !$fill;
            }
        }

        // ── Pie ──
        $pdf->SetY(-30);
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 5, utf8_decode('Reporte generado el ' . date('d/m/Y H:i:s')), 0, 1, 'C');
        $pdf->Cell(0, 5, utf8_decode('Sistema de Gestión Hospitalaria - Confidencial'), 0, 1, 'C');

        $pdf->Output('I', 'Reporte_Admin_' . date('Y-m-d') . '.pdf');
    }

    public function generarReportePacientesPDF($stats) {
        require_once __DIR__ . '/../fpdf182/fpdf.php'; 
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetFillColor(15, 118, 110);
        $pdf->Rect(0, 0, 210, 40, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell(0, 15, utf8_decode('Reporte Individual de Pacientes'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 8, utf8_decode('Sistema de Gestión Hospitalaria - ' . date('d/m/Y')), 0, 1, 'C');
        $pdf->Ln(20);
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetFillColor(230, 230, 230);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(30, 8, 'CEDULA', 1, 0, 'C', true);
        $pdf->Cell(60, 8, 'NOMBRE COMPLETO', 1, 0, 'C', true);
        $pdf->Cell(60, 8, 'CORREO', 1, 0, 'C', true);
        $pdf->Cell(40, 8, 'TELEFONO', 1, 1, 'C', true);

        $pdf->SetFont('Arial', '', 10);
        $sql = "SELECT p.cedula, p.nombres, p.apellidos, l.email, p.telefono 
                FROM pacientes p 
                LEFT JOIN usuarios_login l ON p.id_paciente = l.id_paciente 
                ORDER BY p.apellidos ASC";
        $resultado = mysqli_query($this->conexion, $sql);
        while ($row = mysqli_fetch_assoc($resultado)) {
            $pdf->Cell(30, 8, utf8_decode($row['cedula']), 1, 0, 'C');
            $pdf->Cell(60, 8, utf8_decode($row['nombres'] . ' ' . $row['apellidos']), 1, 0, 'L');
            $pdf->Cell(60, 8, utf8_decode($row['email'] ?? ''), 1, 0, 'L');
            $pdf->Cell(40, 8, utf8_decode($row['telefono']), 1, 1, 'C');
        }
        
        $pdf->Output('I', 'reporte_pacientes.pdf');
    }

    // ══════════════════════════════════════════════════════════════════
    // REPORTES ROL MÉDICO
    // ══════════════════════════════════════════════════════════════════

    /**
     * Consulta: Pacientes únicos atendidos por un médico (con última fecha y total de consultas).
     * Usa sentencia preparada.
     * @param int $id_medico
     * @return array
     */
    public function obtenerPacientesAtendidosPorMedico($id_medico) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT p.cedula,
                    CONCAT(p.nombres, ' ', p.apellidos) AS nombre_completo,
                    MAX(c.fecha_consulta)              AS ultima_atencion,
                    COUNT(c.id_consulta)               AS total_consultas
             FROM consultas c
             INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
             WHERE c.id_medico = ?
             GROUP BY p.id_paciente
             ORDER BY ultima_atencion DESC"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_medico);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($f = mysqli_fetch_assoc($res)) {
            $rows[] = $f;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }

    /**
     * Consulta: Evolución clínica de un paciente con un médico específico (orden cronológico ASC).
     * @param int $id_paciente
     * @param int $id_medico
     * @return array
     */
    public function obtenerEvolucionPacientePorMedico($id_paciente, $id_medico) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT c.fecha_consulta AS fecha,
                    '00:00:00' AS hora,
                    c.diagnostico,
                    r.detalle_receta AS receta_medica
             FROM consultas c
             LEFT JOIN recetas_medicas r ON r.id_consulta = c.id_consulta
             WHERE c.id_paciente = ?
               AND c.id_medico   = ?
             ORDER BY c.fecha_consulta ASC"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $id_paciente, $id_medico);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($f = mysqli_fetch_assoc($res)) {
            $rows[] = $f;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }

    /**
     * Consulta: Detalle de una cita para el ticket (verifica que pertenezca al paciente).
     * @param int $id_cita
     * @param int $id_paciente
     * @return array|null
     */
    public function obtenerDetalleCitaParaTicket($id_cita, $id_paciente) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT c.id_cita,
                    c.fecha,
                    c.hora,
                    c.estado,
                    CONCAT(p.nombres, ' ', p.apellidos) AS paciente_nombre,
                    CONCAT(m.nombres, ' ', m.apellidos) AS medico_nombre,
                    m.especialidad
             FROM citas_programadas c
             INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
             INNER JOIN medicos m ON c.id_medico   = m.id_medico
             WHERE c.id_cita      = ?
               AND c.id_paciente  = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $id_cita, $id_paciente);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $fila = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);
        return $fila;
    }

    // ──────────────────────────────────────
    // PDF 1 — HISTORIAL GLOBAL DEL MÉDICO (A4)
    // ──────────────────────────────────────

    /**
     * Genera PDF A4 con la lista de todos los pacientes únicos atendidos por el médico.
     * @param array  $pacientes  Resultado de obtenerPacientesAtendidosPorMedico()
     * @param array  $medico     ['nombre', 'apellido', 'especialidad']
     */
    public function generarHistorialGlobalMedicoPDF($pacientes, $medico) {
        require_once __DIR__ . '/../fpdf182/fpdf.php';

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 22);

        // ── Encabezado institucional ──
        $pdf->SetFillColor(15, 118, 110);
        $pdf->Rect(0, 0, 210, 45, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->SetY(8);
        $pdf->Cell(0, 10, utf8_decode('Sistema de Gestión Hospitalaria'), 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 8, utf8_decode('Historial Global de Pacientes Atendidos'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(0, 7,
            utf8_decode('Dr(a). ' . $medico['nombre'] . ' ' . $medico['apellido'] .
                        '   |   ' . $medico['especialidad'] .
                        '   |   Generado: ' . date('d/m/Y H:i')),
            0, 1, 'C');
        $pdf->Ln(16);

        // ── Encabezado de tabla ──
        $pdf->SetFillColor(15, 118, 110);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(10,  9, utf8_decode('Nº'),               1, 0, 'C', true);
        $pdf->Cell(32,  9, utf8_decode('Cédula'),           1, 0, 'C', true);
        $pdf->Cell(72,  9, 'Nombre Completo',               1, 0, 'C', true);
        $pdf->Cell(40,  9, utf8_decode('Última Atención'),  1, 0, 'C', true);
        $pdf->Cell(36,  9, 'Total Consultas',               1, 1, 'C', true);

        // ── Filas de datos ──
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(30, 41, 59);
        $fila      = false;
        $contador  = 0;

        foreach ($pacientes as $p) {
            $contador++;
            $pdf->SetFillColor(248, 250, 252);
            $pdf->Cell(10,  8, $contador, 1, 0, 'C', $fila);
            $pdf->Cell(32,  8, utf8_decode($p['cedula']),         1, 0, 'C', $fila);
            $pdf->Cell(72,  8, utf8_decode($p['nombre_completo']),1, 0, 'L', $fila);
            $fechaF = !empty($p['ultima_atencion'])
                ? date('d/m/Y', strtotime($p['ultima_atencion']))
                : '-';
            $pdf->Cell(40,  8, $fechaF,                           1, 0, 'C', $fila);
            $pdf->Cell(36,  8, $p['total_consultas'],             1, 1, 'C', $fila);
            $fila = !$fila;
        }

        // ── Totalizador ──
        $pdf->Ln(4);
        $pdf->SetFillColor(240, 253, 250);
        $pdf->SetDrawColor(15, 118, 110);
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 9,
            utf8_decode('Total de pacientes únicos atendidos: ' . $contador),
            1, 1, 'C', true);

        // ── Pie de página ──
        $pdf->SetY(-28);
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(3);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 5, utf8_decode('Documento confidencial — generado el ' . date('d/m/Y H:i:s')), 0, 1, 'C');
        $pdf->Cell(0, 5, utf8_decode('Sistema de Gestión Hospitalaria — Todos los derechos reservados'), 0, 1, 'C');

        header('Content-Type: application/pdf');
        $pdf->Output('I', 'Historial_Global_' . date('Y-m-d') . '.pdf');
    }

    // ──────────────────────────────────────
    // PDF 2 — FICHA DE EVOLUCIÓN CLÍNICA (A4)
    // ──────────────────────────────────────

    /**
     * Genera PDF A4 en formato expediente clínico con bloques por consulta.
     * @param array $evoluciones  Resultado de obtenerEvolucionPacientePorMedico()
     * @param array $paciente     ['nombre', 'apellido', 'cedula']
     * @param array $medico       ['nombre', 'apellido', 'especialidad']
     */
    public function generarFichaEvolucionPDF($evoluciones, $paciente, $medico) {
        require_once __DIR__ . '/../fpdf182/fpdf.php';

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 25);

        // ── Encabezado institucional ──
        $pdf->SetFillColor(15, 118, 110);
        $pdf->Rect(0, 0, 210, 45, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 17);
        $pdf->SetY(7);
        $pdf->Cell(0, 10, utf8_decode('Sistema de Gestión Hospitalaria'), 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 8, utf8_decode('Ficha de Evolución Clínica'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 7,
            utf8_decode('Dr(a). ' . $medico['nombre'] . ' ' . $medico['apellido'] .
                        '   —   ' . $medico['especialidad']),
            0, 1, 'C');
        $pdf->Ln(14);

        // ── Datos del Paciente ──
        $pdf->SetFillColor(240, 253, 250);
        $pdf->SetDrawColor(15, 118, 110);
        $pdf->SetTextColor(15, 118, 110);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 8, utf8_decode('  Datos del Paciente'), 'LTB', 1, 'L', true);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetFillColor(248, 250, 252);
        $this->pdfCampo($pdf, 'Paciente:', utf8_decode($paciente['nombre'] . ' ' . $paciente['apellido']));
        $this->pdfCampo($pdf, utf8_decode('Cédula:'),  $paciente['cedula']);
        $this->pdfCampo($pdf, 'Total de consultas registradas:', count($evoluciones));
        $pdf->Ln(6);

        // ── Bloques por consulta ──
        $num = 0;
        foreach ($evoluciones as $cons) {
            $num++;
            // Divisoria horizontal entre bloques
            $pdf->SetDrawColor(180, 220, 215);
            $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
            $pdf->Ln(3);

            // Cabecera del bloque: número y fecha en negrita
            $pdf->SetTextColor(15, 118, 110);
            $pdf->SetFont('Arial', 'B', 10);
            $fechaStr = date('d/m/Y', strtotime($cons['fecha']));
            $horaStr  = date('h:i A', strtotime($cons['hora']));
            $pdf->Cell(0, 7,
                utf8_decode("Consulta #{$num}  —  Fecha: {$fechaStr}  |  Hora: {$horaStr}"),
                0, 1, 'L');

            // Diagnóstico
            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(0, 6, utf8_decode('Diagnóstico:'), 0, 1, 'L');
            $pdf->SetFont('Arial', '', 9);
            $pdf->SetFillColor(245, 250, 249);
            $pdf->MultiCell(0, 5.5,
                utf8_decode($cons['diagnostico']),
                'LRB', 'L', true);
            $pdf->Ln(2);

            // Receta
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(0, 6, utf8_decode('Receta Médica:'), 0, 1, 'L');
            $pdf->SetFont('Arial', '', 9);
            $pdf->SetFillColor(245, 248, 255);
            $pdf->MultiCell(0, 5.5,
                utf8_decode($cons['receta_medica']),
                'LRB', 'L', true);
            $pdf->Ln(4);
        }

        // ── Sección de firma ──
        $pdf->Ln(6);
        $pdf->SetDrawColor(100, 116, 139);
        // Se utiliza una línea continua normal ya que FPDF nativo no soporta SetDash()
        $pdf->Line(120, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetX(120);
        $pdf->Cell(80, 5, utf8_decode('Firma y sello del médico'), 0, 1, 'C');

        // ── Pie ──
        $pdf->SetY(-28);
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(3);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 5, utf8_decode('Documento confidencial — generado el ' . date('d/m/Y H:i:s')), 0, 1, 'C');
        $pdf->Cell(0, 5, utf8_decode('Sistema de Gestión Hospitalaria — Todos los derechos reservados'), 0, 1, 'C');

        header('Content-Type: application/pdf');
        $pdf->Output('I', 'Ficha_Evolucion_' . $paciente['cedula'] . '_' . date('Y-m-d') . '.pdf');
    }

    // ──────────────────────────────────────
    // PDF 3 — TICKET DE CITA (80 × 180 mm)
    // ──────────────────────────────────────

    /**
     * Genera un PDF formato ticketera térmica (80 mm de ancho).
     * @param array $cita  Resultado de obtenerDetalleCitaParaTicket()
     */
    public function generarTicketCitaPDF($cita) {
        require_once __DIR__ . '/../fpdf182/fpdf.php';

        // Dimensiones: 80 mm ancho × 180 mm alto
        $pdf = new FPDF('P', 'mm', [80, 180]);
        $pdf->SetMargins(5, 5, 5);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        $anchoUtil = 70; // 80 - 5 - 5

        // ── Encabezado ──
        $pdf->SetFillColor(15, 118, 110);
        $pdf->Rect(0, 0, 80, 22, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetY(3);
        $pdf->Cell($anchoUtil, 7, utf8_decode('GESTIÓN HOSPITALARIA'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell($anchoUtil, 5, utf8_decode('Sistema de Atención Médica'), 0, 1, 'C');
        $pdf->Cell($anchoUtil, 5, utf8_decode('Recordatorio de Cita'), 0, 1, 'C');
        $pdf->Ln(5);

        // ── Separador ──
        $pdf->SetTextColor(80, 80, 80);
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell($anchoUtil, 5, '- - - - - - - - - - - - - - - - - -', 0, 1, 'C');
        $pdf->Ln(1);

        // ── Datos de la cita ──
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetTextColor(15, 118, 110);
        $pdf->Cell($anchoUtil, 5, 'DATOS DE SU CITA', 0, 1, 'C');
        $pdf->Ln(1);

        $pdf->SetTextColor(30, 41, 59);
        $lineH = 5;

        // Paciente
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($anchoUtil, $lineH, 'Paciente:', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell($anchoUtil, $lineH, utf8_decode($cita['paciente_nombre']), 0, 1, 'C');
        $pdf->Ln(1);

        // Médico
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($anchoUtil, $lineH, utf8_decode('Médico:'), 0, 1, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell($anchoUtil, $lineH,
            utf8_decode('Dr(a). ' . $cita['medico_nombre']), 0, 1, 'C');
        $pdf->Ln(1);

        // Especialidad
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($anchoUtil, $lineH, 'Especialidad:', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell($anchoUtil, $lineH, utf8_decode($cita['especialidad']), 0, 1, 'C');
        $pdf->Ln(1);

        // Fecha y hora (destacadas)
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($anchoUtil, $lineH, 'Fecha:', 0, 1, 'L');
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(15, 118, 110);
        $pdf->Cell($anchoUtil, 7,
            date('d/m/Y', strtotime($cita['fecha'])), 0, 1, 'C');

        $pdf->SetFont('Arial', 'B', 7);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->Cell($anchoUtil, $lineH, 'Hora:', 0, 1, 'L');
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(15, 118, 110);
        $pdf->Cell($anchoUtil, 7,
            date('h:i A', strtotime($cita['hora'])), 0, 1, 'C');
        $pdf->Ln(1);

        // ── Separador ──
        $pdf->SetTextColor(80, 80, 80);
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell($anchoUtil, 5, '- - - - - - - - - - - - - - - - - -', 0, 1, 'C');
        $pdf->Ln(1);

        // ── Mensaje de cortesía ──
        $pdf->SetFont('Arial', 'I', 7);
        $pdf->SetTextColor(60, 60, 60);
        $pdf->MultiCell($anchoUtil, 4.5,
            utf8_decode("Por favor, llegue 15 minutos antes de su cita.\n¡Cuide su salud!"),
            0, 'C');

        // ── Número de cita y pie ──
        $pdf->Ln(2);
        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(150, 150, 150);
        $pdf->Cell($anchoUtil, 4, 'ID Cita: #' . $cita['id_cita'], 0, 1, 'C');
        $pdf->Cell($anchoUtil, 4, 'Emitido: ' . date('d/m/Y H:i'), 0, 1, 'C');

        header('Content-Type: application/pdf');
        $pdf->Output('I', 'Ticket_Cita_' . $cita['id_cita'] . '.pdf');
    }

    public function generarHistorialMaestroPDF() {
        require_once __DIR__ . '/../fpdf182/fpdf.php';
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetFillColor(15, 118, 110);
        $pdf->Rect(0, 0, 210, 40, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell(0, 15, utf8_decode('Historial Maestro de Citas'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 8, utf8_decode('Sistema de Gestión Hospitalaria - ' . date('d/m/Y')), 0, 1, 'C');
        $pdf->Ln(20);
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetFillColor(230, 230, 230);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(25, 8, 'FECHA', 1, 0, 'C', true);
        $pdf->Cell(20, 8, 'HORA', 1, 0, 'C', true);
        $pdf->Cell(55, 8, 'PACIENTE', 1, 0, 'C', true);
        $pdf->Cell(55, 8, utf8_decode('MÉDICO'), 1, 0, 'C', true);
        $pdf->Cell(35, 8, 'ESTADO', 1, 1, 'C', true);

        $pdf->SetFont('Arial', '', 9);
        $sql = "SELECT c.fecha, c.hora, c.estado, 
                       p.nombres as p_nombre, p.apellidos as p_apellido,
                       m.nombres as m_nombre, m.apellidos as m_apellido
                FROM citas_programadas c
                INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
                INNER JOIN medicos m ON c.id_medico = m.id_medico
                ORDER BY c.fecha DESC, c.hora DESC";
        $resultado = mysqli_query($this->conexion, $sql);
        while ($row = mysqli_fetch_assoc($resultado)) {
            $pdf->Cell(25, 8, $row['fecha'], 1, 0, 'C');
            $pdf->Cell(20, 8, $row['hora'], 1, 0, 'C');
            $pdf->Cell(55, 8, utf8_decode($row['p_nombre'] . ' ' . $row['p_apellido']), 1, 0, 'L');
            $pdf->Cell(55, 8, utf8_decode($row['m_nombre'] . ' ' . $row['m_apellido']), 1, 0, 'L');
            $pdf->Cell(35, 8, utf8_decode($row['estado']), 1, 1, 'C');
        }

        $pdf->Output('I', 'historial_maestro.pdf');
    }
}
?>
