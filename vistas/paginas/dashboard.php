<?php
// Cálculo de Indicadores Clave de Rendimiento (KPIs) para el panel de control
// Se realizan consultas directas para obtener métricas en tiempo real.

// 1. Indicador: Total de habitaciones disponibles actualmente
$stmt = $pdo->query("SELECT COUNT(*) as total FROM habitaciones WHERE estado = 'disponible'");
$habitaciones_disponibles = $stmt->fetch()['total'];

// 2. Indicador: Cantidad de reservas en espera de confirmación
$stmt = $pdo->query("SELECT COUNT(*) as total FROM reservas WHERE estado = 'pendiente'");
$reservas_pendientes = $stmt->fetch()['total'];

// 3. Indicador: Llegadas (Check-ins) programadas para la fecha actual
$hoy = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reservas WHERE DATE(fecha_entrada) = :hoy AND estado = 'confirmada'");
$stmt->execute([':hoy' => $hoy]);
$entradas_hoy = $stmt->fetch()['total'];

// 4. Indicador: Sumatoria de ingresos por hospedaje en el mes en curso
// Se consideran reservas confirmadas y finalizadas para el cálculo financiero.
$mes_actual = date('m');
$anio_actual = date('Y');
$stmt = $pdo->prepare("
    SELECT SUM(total_habitacion) as total 
    FROM reservas 
    WHERE (estado = 'confirmada' OR estado = 'finalizada') 
    AND MONTH(fecha_creacion) = :mes AND YEAR(fecha_creacion) = :anio
");
$stmt->execute([':mes' => $mes_actual, ':anio' => $anio_actual]);
$ingresos_mes = $stmt->fetch()['total'] ?? 0; 

// Carga de componentes de plantilla (Header y Sidebar)
include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    <h2 class="mb-4">Panel de Control</h2>

    <div class="row mb-4">
        
        <div class="col-md-3">
            <div class="card text-white bg-success mb-3 card-counter h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Disponibles</h5>
                            <h2 class="mb-0"><?php echo $habitaciones_disponibles; ?></h2>
                        </div>
                        <i class="fa-solid fa-bed fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-warning mb-3 card-counter h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Pendientes</h5>
                            <h2 class="mb-0"><?php echo $reservas_pendientes; ?></h2>
                        </div>
                        <i class="fa-solid fa-clock fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-info mb-3 card-counter h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Check-ins Hoy</h5>
                            <h2 class="mb-0"><?php echo $entradas_hoy; ?></h2>
                        </div>
                        <i class="fa-solid fa-suitcase-rolling fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-primary mb-3 card-counter h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Ingresos (Mes)</h5>
                            <h3 class="mb-0">$<?php echo number_format($ingresos_mes, 2); ?></h3>
                        </div>
                        <i class="fa-solid fa-sack-dollar fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Tendencia de Ocupación (Último Año)</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area" style="height: 350px;">
                        <canvas id="graficaOcupacion"></canvas> 
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Estado de Reservas</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie" style="height: 350px;">
                        <canvas id="graficaEstados"></canvas> 
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // Inicialización de contextos gráficos (Canvas API)
    const ctxOcupacion = document.getElementById('graficaOcupacion');
    const ctxEstados = document.getElementById('graficaEstados');

    // Validación de existencia de elementos antes de solicitar datos
    if (ctxOcupacion && ctxEstados) {
        
        // Solicitud asíncrona para obtención de datos estadísticos (JSON)
        fetch('controladores/ReservaControlador.php?accion=estadisticas')
            .then(response => response.json())
            .then(data => {
                
                // --- Configuración y renderizado: Gráfico de líneas (Tendencia de Ocupación) ---
                new Chart(ctxOcupacion, {
                    type: 'line',
                    data: {
                        labels: data.ocupacion.labels, // Etiquetas de eje X (Meses)
                        datasets: [{
                            label: "Reservas",
                            lineTension: 0.3,
                            backgroundColor: "rgba(78, 115, 223, 0.05)",
                            borderColor: "rgba(78, 115, 223, 1)",
                            pointRadius: 3,
                            pointBackgroundColor: "rgba(78, 115, 223, 1)",
                            pointBorderColor: "rgba(78, 115, 223, 1)",
                            pointHoverRadius: 3,
                            pointHoverBackgroundColor: "rgba(78, 115, 223, 1)",
                            pointHoverBorderColor: "rgba(78, 115, 223, 1)",
                            pointHitRadius: 10,
                            pointBorderWidth: 2,
                            data: data.ocupacion.valores, // Valores numéricos
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        layout: { padding: { left: 10, right: 25, top: 25, bottom: 0 } },
                        scales: {
                            x: { grid: { display: false, drawBorder: false } },
                            y: { ticks: { maxTicksLimit: 5, padding: 10 }, grid: { color: "rgb(234, 236, 244)", zeroLineColor: "rgb(234, 236, 244)", drawBorder: false } }
                        },
                        plugins: {
                            legend: { display: false }
                        }
                    }
                });

                // --- Configuración y renderizado: Gráfico de Donut (Distribución de Estados) ---
                new Chart(ctxEstados, {
                    type: 'doughnut',
                    data: {
                        labels: data.estados.labels, 
                        datasets: [{
                            data: data.estados.valores,
                            backgroundColor: ['#4e73df', '#f6c23e', '#e74a3b', '#1cc88a'],
                            hoverBackgroundColor: ['#2e59d9', '#f4b619', '#e02d1b', '#17a673'],
                            hoverBorderColor: "rgba(234, 236, 244, 1)",
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' }
                        },
                        cutout: '70%', // Ajuste visual: Radio interno del gráfico
                    },
                });

            })
            .catch(error => console.error('Error al cargar datos de gráficas:', error));
    }
});
</script>

<?php 
include 'vistas/plantillas/footer.php'; 
?>