<?php
/**
 * reportes.php
 * Módulo de generación de informes financieros.
 * Permite el filtrado por rangos de fecha y la visualización detallada de ingresos por hospedaje y servicios adicionales.
 */

// 1. Configuración de parámetros de filtrado temporal
// Se establecen fechas predeterminadas (inicio y fin del mes actual) si no se reciben parámetros GET.
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin    = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-t');

// 2. Ejecución de consulta de reporte financiero
// Recupera datos de reservas y clientes. Incluye una subconsulta para calcular la sumatoria
// de consumos adicionales (tabla 'consumos') asociados a cada reserva.
// Se excluyen las reservas canceladas para mantener la integridad de los ingresos proyectados/reales.
$sql = "SELECT 
            r.id_reserva, r.codigo, r.fecha_entrada, r.fecha_salida, r.estado, r.total_habitacion,
            c.nombre, c.apellido,
            (SELECT IFNULL(SUM(total_consumo), 0) FROM consumos WHERE id_reserva = r.id_reserva) as total_extras
        FROM reservas r
        INNER JOIN clientes c ON r.id_cliente = c.id_cliente
        WHERE r.fecha_entrada BETWEEN :inicio AND :fin
        AND r.estado != 'cancelada' 
        ORDER BY r.fecha_entrada DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':inicio' => $fecha_inicio, ':fin' => $fecha_fin]);
$datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Procesamiento y cálculo de totales
// Iteración sobre el conjunto de resultados para acumular los ingresos por categoría (hospedaje vs extras).
$suma_habitacion = 0;
$suma_extras = 0;

foreach ($datos as $d) {
    $suma_habitacion += $d['total_habitacion'];
    $suma_extras += $d['total_extras'];
}
$total_ingresos = $suma_habitacion + $suma_extras;

include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2 class="text-dark">Reporte de Ingresos</h2>
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="fa-solid fa-print me-2"></i> Imprimir Reporte
        </button>
    </div>

    <div class="card shadow mb-4 no-print">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <input type="hidden" name="pagina" value="reportes">
                
                <div class="col-md-4">
                    <label class="form-label">Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" class="form-control" value="<?php echo $fecha_inicio; ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fecha Fin</label>
                    <input type="date" name="fecha_fin" class="form-control" value="<?php echo $fecha_fin; ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa-solid fa-filter me-2"></i> Filtrar Resultados
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Hospedaje</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                $<?php echo number_format($suma_habitacion, 2); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fa-solid fa-bed fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Consumos Extras</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                $<?php echo number_format($suma_extras, 2); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fa-solid fa-utensils fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-warning shadow h-100 py-2 bg-light">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Ingreso Total del Periodo</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                $<?php echo number_format($total_ingresos, 2); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fa-solid fa-sack-dollar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Detalle de Operaciones (<?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?>)</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha</th>
                            <th>Reserva / Cliente</th>
                            <th>Estado</th>
                            <th class="text-end">Hospedaje</th>
                            <th class="text-end">Extras</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($datos) > 0): ?>
                            <?php foreach($datos as $fila): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($fila['fecha_entrada'])); ?></td>
                                <td>
                                    <strong>#<?php echo $fila['codigo'] ?? $fila['id_reserva']; ?></strong><br>
                                    <?php echo $fila['nombre'] . ' ' . $fila['apellido']; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo ($fila['estado'] == 'finalizada') ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($fila['estado']); ?>
                                    </span>
                                </td>
                                <td class="text-end">$<?php echo number_format($fila['total_habitacion'], 2); ?></td>
                                <td class="text-end">$<?php echo number_format($fila['total_extras'], 2); ?></td>
                                <td class="text-end fw-bold text-dark">
                                    $<?php echo number_format($fila['total_habitacion'] + $fila['total_extras'], 2); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No hay movimientos registrados en este periodo.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-secondary fw-bold">
                            <td colspan="3" class="text-end">TOTALES:</td>
                            <td class="text-end">$<?php echo number_format($suma_habitacion, 2); ?></td>
                            <td class="text-end">$<?php echo number_format($suma_extras, 2); ?></td>
                            <td class="text-end">$<?php echo number_format($total_ingresos, 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

</div>

<style>
@media print {
    .no-print, #sidebar, #accordionSidebar, .navbar {
        display: none !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .container-fluid {
        width: 100% !important;
        padding: 0 !important;
    }
}
</style>

<?php include 'vistas/plantillas/footer.php'; ?>