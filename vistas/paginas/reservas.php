<?php
/**
 * reservas.php
 * Gestión central de reservas de habitaciones.
 * Incluye funcionalidades para crear, editar, cancelar y agregar consumos adicionales.
 */

// 1. Recuperación del listado de reservas
// Se utiliza una consulta compleja con JOINs para obtener datos del cliente y la habitación.
// Se incluye una subconsulta para calcular la sumatoria total de consumos extra en una sola ejecución.
$sql = "SELECT 
            r.*, 
            c.nombre as cli_nombre, 
            c.apellido as cli_apellido, 
            h.numero as hab_numero,
            (SELECT SUM(total_consumo) FROM consumos WHERE id_reserva = r.id_reserva) as total_extras
        FROM reservas r 
        INNER JOIN clientes c ON r.id_cliente = c.id_cliente 
        INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion 
        ORDER BY r.fecha_entrada DESC";
        
$stmt = $pdo->query($sql);
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Recuperación de clientes activos para el selector de formulario
$clientes = $pdo->query("SELECT * FROM clientes ORDER BY apellido ASC")->fetchAll(PDO::FETCH_ASSOC);

// 3. Recuperación del inventario de habitaciones (incluyendo tarifas base)
$habitaciones = $pdo->query("SELECT h.*, c.nombre as cat_nombre, c.tarifa_base 
                             FROM habitaciones h 
                             JOIN categorias c ON h.id_categoria = c.id_categoria 
                             ORDER BY h.numero ASC")->fetchAll(PDO::FETCH_ASSOC);

// 4. Recuperación del catálogo de servicios para el módulo de consumos extra
$servicios_extras = $pdo->query("SELECT * FROM servicios ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    
    <?php if(isset($_GET['mensaje'])): ?>
        <div class="alert alert-dismissible fade show <?php echo strpos($_GET['mensaje'], 'error') === false ? 'alert-success' : 'alert-danger'; ?>">
            <?php 
                switch($_GET['mensaje']) {
                    case 'guardado': echo "Reserva guardada exitosamente."; break;
                    case 'eliminado': echo "Reserva eliminada."; break;
                    case 'error_fechas': echo "Error: La fecha de salida debe ser posterior a la de entrada."; break;
                    default: echo "Operación realizada."; break;
                }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark">Gestión de Reservas</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalReserva">
            <i class="fa-solid fa-calendar-plus me-2"></i> Nueva Reserva
        </button>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Código</th>
                            <th>Habitación</th>
                            <th>Cliente</th>
                            <th>Fechas</th>
                            <th>Total ($)</th>
                            <th>Estado</th>
                            <th style="width: 180px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reservas as $res): ?>
                            <tr>
                                <td class="fw-bold text-primary">
                                    #<?php echo $res['codigo'] ?? $res['id_reserva']; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary fs-6">Hab <?php echo $res['hab_numero']; ?></span>
                                </td>
                                <td><?php echo $res['cli_nombre'] . ' ' . $res['cli_apellido']; ?></td>
                                <td>
                                    <small class="d-block">In: <?php echo date('d/m/Y', strtotime($res['fecha_entrada'])); ?></small>
                                    <small class="d-block">Out: <?php echo date('d/m/Y', strtotime($res['fecha_salida'])); ?></small>
                                </td>
                                
                                <td class="fw-bold text-success">
                                    <?php 
                                        $total_habitacion = $res['total_habitacion'];
                                        $total_extras = $res['total_extras'] ?? 0;
                                        $gran_total = $total_habitacion + $total_extras;
                                        
                                        echo "$" . number_format($gran_total, 2); 
                                    ?>
                                    <?php if($total_extras > 0): ?>
                                        <br>
                                        <small class="text-muted" style="font-size: 0.7em;">
                                            (H:<?php echo number_format($total_habitacion,0); ?> + E:<?php echo number_format($total_extras,0); ?>)
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php 
                                    $color = 'secondary';
                                    if($res['estado'] == 'confirmada') $color = 'primary';
                                    if($res['estado'] == 'finalizada') $color = 'success';
                                    if($res['estado'] == 'cancelada') $color = 'danger';
                                    ?>
                                    <span class="badge bg-<?php echo $color; ?>">
                                        <?php echo ucfirst($res['estado']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($res['estado'] == 'confirmada' || $res['estado'] == 'pendiente'): ?>
                                    <button class="btn btn-sm btn-success btn-consumo" 
                                            title="Agregar Gasto Extra"
                                            data-id="<?php echo $res['id_reserva']; ?>"
                                            data-codigo="<?php echo $res['codigo']; ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalConsumo">
                                        <i class="fa-solid fa-cart-plus"></i>
                                    </button>
                                    <?php endif; ?>

                                    <a href="ticket.php?id=<?php echo $res['id_reserva']; ?>" 
                                       target="_blank" 
                                       class="btn btn-sm btn-secondary" 
                                       title="Imprimir Recibo">
                                        <i class="fa-solid fa-print"></i>
                                    </a>

                                    <button class="btn btn-sm btn-warning btn-editar" 
                                            data-id="<?php echo $res['id_reserva']; ?>"
                                            data-cliente="<?php echo $res['id_cliente']; ?>"
                                            data-habitacion="<?php echo $res['id_habitacion']; ?>"
                                            data-entrada="<?php echo date('Y-m-d', strtotime($res['fecha_entrada'])); ?>"
                                            data-salida="<?php echo date('Y-m-d', strtotime($res['fecha_salida'])); ?>"
                                            data-total="<?php echo $res['total_habitacion']; ?>"
                                            data-estado="<?php echo $res['estado']; ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalReserva">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    
                                    <a href="controladores/ReservaControlador.php?accion=eliminar&id=<?php echo $res['id_reserva']; ?>" 
                                       class="btn btn-sm btn-danger btn-eliminar">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalReserva" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tituloModal">Nueva Reserva</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="controladores/ReservaControlador.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" id="id_reserva" name="id_reserva" value="">
                    <input type="hidden" id="accion" name="accion" value="guardar">
                    <input type="hidden" name="id_usuario" value="<?php echo $_SESSION['usuario_id']; ?>">

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Cliente *</label>
                            <select class="form-select" id="id_cliente" name="id_cliente" required>
                                <option value="">Seleccione Cliente...</option>
                                <?php foreach($clientes as $cli): ?>
                                    <option value="<?php echo $cli['id_cliente']; ?>">
                                        <?php echo $cli['documento'] . ' - ' . $cli['nombre'] . ' ' . $cli['apellido']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Habitación *</label>
                            <select class="form-select" id="id_habitacion" name="id_habitacion" required onchange="calcularTotal()">
                                <option value="" data-precio="0">Seleccione Habitación...</option>
                                <?php foreach($habitaciones as $h): ?>
                                    <option value="<?php echo $h['id_habitacion']; ?>" 
                                            data-precio="<?php echo $h['tarifa_base']; ?>">
                                        Hab <?php echo $h['numero']; ?> - <?php echo $h['cat_nombre']; ?> 
                                        ($<?php echo $h['tarifa_base']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Fecha Entrada</label>
                            <input type="date" class="form-control" id="fecha_entrada" name="fecha_entrada" required onchange="calcularTotal()">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha Salida</label>
                            <input type="date" class="form-control" id="fecha_salida" name="fecha_salida" required onchange="calcularTotal()">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Total Habitación ($)</label>
                            <input type="number" class="form-control bg-light" id="total_habitacion" name="total_habitacion" readonly>
                            <small class="text-muted">Calculado automáticamente según días y tarifa.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="pendiente">Pendiente</option>
                                <option value="confirmada">Confirmada</option>
                                <option value="cancelada">Cancelada</option>
                                <option value="finalizada">Finalizada</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Reserva</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalConsumo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Agregar Consumo Extra</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="controladores/ConsumoControlador.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="guardar_consumo">
                    <input type="hidden" id="consumo_id_reserva" name="id_reserva" value=""> 

                    <div class="alert alert-light border">
                        <i class="fa-solid fa-receipt me-2"></i> Reserva: <strong id="lbl_codigo_reserva">...</strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Seleccione Servicio/Producto</label>
                        <select class="form-select" name="id_servicio" required>
                            <option value="">Seleccione...</option>
                            <?php foreach($servicios_extras as $se): ?>
                                <option value="<?php echo $se['id_servicio']; ?>">
                                    <?php echo $se['nombre']; ?> - $<?php echo number_format($se['precio'], 2); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Cantidad</label>
                        <input type="number" class="form-control" name="cantidad" value="1" min="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Agregar Cargo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'vistas/plantillas/footer.php'; ?>

<script>
    // Gestión del contexto de apilamiento (z-index)
    // Se mueven los contenedores modales al final del DOM para prevenir conflictos visuales.
    var modalReserva = document.getElementById('modalReserva');
    if (modalReserva) {
        document.body.appendChild(modalReserva);
    }
    
    var modalConsumo = document.getElementById('modalConsumo');
    if (modalConsumo) {
        document.body.appendChild(modalConsumo);
    }

    /**
     * Función: calcularTotal
     * Realiza el cálculo dinámico del costo de hospedaje en el frontend.
     * Fórmula: (Fecha Salida - Fecha Entrada) * Tarifa Base Habitación
     */
    function calcularTotal() {
        const entrada = document.getElementById('fecha_entrada').value;
        const salida = document.getElementById('fecha_salida').value;
        const selectHab = document.getElementById('id_habitacion');
        
        // Obtención de la tarifa desde el atributo personalizado data-precio
        const precioNoche = parseFloat(selectHab.options[selectHab.selectedIndex].dataset.precio) || 0;

        if(entrada && salida && precioNoche > 0) {
            const date1 = new Date(entrada);
            const date2 = new Date(salida);
            
            // Cálculo de diferencia temporal en días
            const diffTime = Math.abs(date2 - date1);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)); 

            // Validación: La fecha de salida debe ser posterior
            if(date2 > date1) {
                document.getElementById('total_habitacion').value = (diffDays * precioNoche).toFixed(2);
            } else {
                document.getElementById('total_habitacion').value = "0.00";
            }
        }
    }

    // Inicialización de eventos al cargar la ventana
    window.addEventListener('load', function() {

        // 1. EVENTO EDITAR: Carga de datos en Modal
        // Utiliza delegación de eventos para soportar la paginación de tablas dinámicas.
        $(document).on('click', '.btn-editar', function() {
            $('#tituloModal').text('Editar Reserva');
            $('#id_reserva').val($(this).data('id'));
            $('#id_cliente').val($(this).data('cliente'));
            $('#id_habitacion').val($(this).data('habitacion'));
            $('#fecha_entrada').val($(this).data('entrada'));
            $('#fecha_salida').val($(this).data('salida'));
            $('#total_habitacion').val($(this).data('total'));
            $('#estado').val($(this).data('estado'));
        });

        // 2. EVENTO CONSUMO: Preparación de Modal de Extras
        $(document).on('click', '.btn-consumo', function() {
            var idReserva = $(this).data('id');
            var codigoReserva = $(this).data('codigo');
            
            $('#consumo_id_reserva').val(idReserva);
            $('#lbl_codigo_reserva').text(codigoReserva || '#' + idReserva);
        });

        // 3. LIMPIEZA DE FORMULARIOS
        $('#modalReserva').on('hidden.bs.modal', function () {
            $('#tituloModal').text('Nueva Reserva');
            $('form')[0].reset();
            $('#id_reserva').val('');
        });

        // 4. CONFIRMACIÓN DE ELIMINACIÓN
        // Alerta de seguridad para prevenir borrado accidental de datos críticos.
        $(document).on('click', '.btn-eliminar', function(e) {
            e.preventDefault();
            var link = $(this).attr('href');
            
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Se eliminará la reserva y liberará la habitación.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = link;
                }
            });
        });

    });
</script>