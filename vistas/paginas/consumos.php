<?php
// Consulta de historial de consumos
// Se utilizan sentencias JOIN para recuperar información descriptiva de Reservas y Servicios
// en lugar de mostrar únicamente identificadores numéricos (IDs).
$sql = "SELECT c.*, r.codigo as reserva_codigo, s.nombre as servicio_nombre, s.tipo 
        FROM consumos c 
        INNER JOIN reservas r ON c.id_reserva = r.id_reserva 
        INNER JOIN servicios s ON c.id_servicio = s.id_servicio 
        ORDER BY c.fecha_consumo DESC";
$stmt = $pdo->query($sql);
$consumos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Inclusión de componentes de estructura (Encabezado y Barra Lateral)
include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark">Historial de Consumos</h2>
        <a href="index.php?pagina=reservas" class="btn btn-primary">
            <i class="fa-solid fa-plus me-2"></i> Nuevo Consumo (Ir a Reservas)
        </a>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha</th>
                            <th>Reserva</th>
                            <th>Producto/Servicio</th>
                            <th>Cant.</th>
                            <th>Total</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($consumos as $con): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($con['fecha_consumo'])); ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo $con['reserva_codigo'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $con['servicio_nombre']; ?>
                                <small class="text-muted">(<?php echo ucfirst($con['tipo']); ?>)</small>
                            </td>
                            <td class="text-center"><?php echo $con['cantidad']; ?></td>
                            <td class="fw-bold text-success">$<?php echo number_format($con['total_consumo'], 2); ?></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-warning btn-editar"
                                        data-id="<?php echo $con['id_consumo']; ?>"
                                        data-cantidad="<?php echo $con['cantidad']; ?>"
                                        data-servicio="<?php echo $con['servicio_nombre']; ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#modalEditarConsumo">
                                    <i class="fa-solid fa-pen"></i>
                                </button>

                                <a href="controladores/ConsumoControlador.php?accion=eliminar&id=<?php echo $con['id_consumo']; ?>" 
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

<div class="modal fade" id="modalEditarConsumo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">Editar Consumo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="controladores/ConsumoControlador.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="editar_cantidad">
                    <input type="hidden" name="id_consumo" id="id_consumo">
                    
                    <div class="mb-3">
                        <label class="form-label">Producto:</label>
                        <input type="text" class="form-control" id="nombre_servicio" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nueva Cantidad:</label>
                        <input type="number" class="form-control" name="cantidad" id="cantidad" min="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'vistas/plantillas/footer.php'; ?>

<script>
    // Gestión de ubicación del Modal en el DOM
    // Se mueve el elemento al final del 'body' para prevenir conflictos de superposición (z-index).
    var modalC = document.getElementById('modalEditarConsumo');
    if (modalC) {
        document.body.appendChild(modalC);
    }

    window.addEventListener('load', function() {
        // 1. GESTIÓN DE EDICIÓN
        // Delegación de evento para capturar clicks en botones generados dinámicamente
        // y poblar el formulario del modal con los datos correspondientes.
        $(document).on('click', '.btn-editar', function() {
            $('#id_consumo').val($(this).data('id'));
            $('#cantidad').val($(this).data('cantidad'));
            $('#nombre_servicio').val($(this).data('servicio'));
        });

        // 2. GESTIÓN DE ELIMINACIÓN
        // Intercepción del evento click para solicitar confirmación del usuario via SweetAlert.
        $(document).on('click', '.btn-eliminar', function(e) {
            e.preventDefault();
            var link = $(this).attr('href');
            Swal.fire({
                title: '¿Eliminar consumo?',
                text: "Se restará del total de la reserva.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = link;
            });
        });
    });
</script>