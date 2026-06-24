<?php
// view/admin/reportes.php
// Convertimos los datos PHP a JSON para que Chart.js los pueda consumir

// 1. Citas por mes (Line chart)
$labelsMes = [];
$dataMesConfirmadas = [];
$dataMesAtendidas = [];
$dataMesCanceladas = [];

foreach ($citasPorMes as $cm) {
    $labelsMes[] = $cm['etiqueta'];
    $dataMesConfirmadas[] = $cm['confirmadas'];
    $dataMesAtendidas[] = $cm['atendidas'];
    $dataMesCanceladas[] = $cm['canceladas'];
}

// 2. Citas por Médico (Bar chart)
$labelsMedico = [];
$dataMedicoTotal = [];

foreach (array_slice($citasPorMedico, 0, 10) as $cm) { // Top 10
    $labelsMedico[] = $cm['medico'];
    $dataMedicoTotal[] = $cm['total_citas'];
}

// 3. Distribución de Especialidades (Doughnut chart)
$labelsEspecialidad = [];
$dataEspecialidad = [];

foreach ($especialidades as $esp) {
    $labelsEspecialidad[] = $esp['especialidad'];
    $dataEspecialidad[] = $esp['total'];
}
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-800 text-primario m-0">Reportes Gerenciales</h2>
            <p class="text-muted-custom">Visualización estadística y exportación PDF.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="AdminController.php?action=exportar_pdf_pacientes" target="_blank" class="btn-primary-custom">
                <i class="bi bi-people-fill text-white"></i> Reporte Pacientes
            </a>
            <a href="AdminController.php?action=exportar_pdf_historial" target="_blank" class="btn-primary-custom">
                <i class="bi bi-journal-medical text-white"></i> Historial Maestro
            </a>
        </div>
    </div>

    <!-- KPIs Rápidos -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card-custom bg-primario-light border-0">
                <div class="card-body-custom text-center">
                    <h6 class="text-primario fw-600">Total Pacientes</h6>
                    <h2 class="fw-800 text-primario m-0"><?= $estadisticas['usuarios']['Paciente'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-custom bg-exito-light border-0">
                <div class="card-body-custom text-center">
                    <h6 class="text-exito fw-600">Atenciones Realizadas</h6>
                    <h2 class="fw-800 text-exito m-0"><?= $estadisticas['total_atenciones'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-custom bg-warning-light border-0">
                <div class="card-body-custom text-center">
                    <h6 class="text-warning fw-600">Citas Pendientes</h6>
                    <h2 class="fw-800 text-warning m-0"><?= $estadisticas['citas']['Confirmada'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-custom bg-error-light border-0">
                <div class="card-body-custom text-center">
                    <h6 class="text-error fw-600">Citas Canceladas</h6>
                    <h2 class="fw-800 text-error m-0"><?= $estadisticas['citas']['Cancelada'] ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráficos -->
    <div class="charts-grid">
        <!-- Tendencia de citas (Últimos 6 meses) -->
        <div class="chart-container" style="grid-column: 1 / -1;">
            <h5 class="text-primario fw-700 mb-4 border-bottom pb-2">Tendencia Mensual de Citas</h5>
            <canvas id="chartTendenciaMes"></canvas>
        </div>

        <!-- Citas por Médico (Top 10) -->
        <div class="chart-container">
            <h5 class="text-primario fw-700 mb-4 border-bottom pb-2">Top 10 Médicos por Demanda</h5>
            <canvas id="chartMedicos"></canvas>
        </div>

        <!-- Especialidades más solicitadas -->
        <div class="chart-container">
            <h5 class="text-primario fw-700 mb-4 border-bottom pb-2">Demanda por Especialidad</h5>
            <canvas id="chartEspecialidades"></canvas>
        </div>
    </div>
</div>

<!-- PASAR DATOS A JS -->
<script>
    window.chartData = {
        meses: {
            labels: <?= json_encode($labelsMes) ?>,
            confirmadas: <?= json_encode($dataMesConfirmadas) ?>,
            atendidas: <?= json_encode($dataMesAtendidas) ?>,
            canceladas: <?= json_encode($dataMesCanceladas) ?>
        },
        medicos: {
            labels: <?= json_encode($labelsMedico) ?>,
            data: <?= json_encode($dataMedicoTotal) ?>
        },
        especialidades: {
            labels: <?= json_encode($labelsEspecialidad) ?>,
            data: <?= json_encode($dataEspecialidad) ?>
        }
    };
</script>
