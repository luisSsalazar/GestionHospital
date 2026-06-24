/**
 * charts.js
 * Inicialización de gráficos de Chart.js para el panel de reportes de Administración.
 * Consume la variable global `window.chartData` inyectada en PHP.
 */

document.addEventListener('DOMContentLoaded', () => {

    if (typeof window.chartData === 'undefined') return;

    // Configuración global de fuentes
    Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
    Chart.defaults.color = '#64748b'; // texto secundario

    // Paleta de colores
    const colors = {
        primary: '#4361ee',
        primaryLight: 'rgba(67, 97, 238, 0.2)',
        success: '#10b981',
        successLight: 'rgba(16, 185, 129, 0.2)',
        danger: '#ef4444',
        dangerLight: 'rgba(239, 68, 68, 0.2)',
        warning: '#f59e0b',
        info: '#3b82f6',
        purple: '#8b5cf6',
        pink: '#ec4899',
        teal: '#14b8a6'
    };

    // Array de colores para Doughnut
    const doughnutColors = [
        colors.primary, colors.teal, colors.purple, colors.pink, 
        colors.warning, colors.success, colors.info
    ];

    // ─────────────────────────────────────────────────────────
    // 1. Gráfico de Tendencia Mensual (Line)
    // ─────────────────────────────────────────────────────────
    const ctxTendencia = document.getElementById('chartTendenciaMes');
    if (ctxTendencia) {
        new Chart(ctxTendencia, {
            type: 'line',
            data: {
                labels: window.chartData.meses.labels,
                datasets: [
                    {
                        label: 'Confirmadas',
                        data: window.chartData.meses.confirmadas,
                        borderColor: colors.primary,
                        backgroundColor: colors.primaryLight,
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Atendidas',
                        data: window.chartData.meses.atendidas,
                        borderColor: colors.success,
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        borderDash: [5, 5],
                        tension: 0.3
                    },
                    {
                        label: 'Canceladas',
                        data: window.chartData.meses.canceladas,
                        borderColor: colors.danger,
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }

    // ─────────────────────────────────────────────────────────
    // 2. Gráfico Top Médicos (Bar)
    // ─────────────────────────────────────────────────────────
    const ctxMedicos = document.getElementById('chartMedicos');
    if (ctxMedicos) {
        new Chart(ctxMedicos, {
            type: 'bar',
            data: {
                labels: window.chartData.medicos.labels,
                datasets: [{
                    label: 'Total Citas Asignadas',
                    data: window.chartData.medicos.data,
                    backgroundColor: colors.primary,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }

    // ─────────────────────────────────────────────────────────
    // 3. Gráfico de Especialidades (Doughnut)
    // ─────────────────────────────────────────────────────────
    const ctxEspecialidades = document.getElementById('chartEspecialidades');
    if (ctxEspecialidades) {
        new Chart(ctxEspecialidades, {
            type: 'doughnut',
            data: {
                labels: window.chartData.especialidades.labels,
                datasets: [{
                    data: window.chartData.especialidades.data,
                    backgroundColor: doughnutColors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'right',
                    }
                }
            }
        });
    }
});
