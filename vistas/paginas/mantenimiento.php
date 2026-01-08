<?php
/**
 * mantenimiento.php
 * Vista para la gestión de incidencias técnicas y limpieza.
 * Permite reportar nuevos daños y finalizar trabajos de mantenimiento, liberando las habitaciones.
 */

// 1. Recuperación del historial completo de incidencias de mantenimiento
// Se utiliza JOIN para obtener el número de habitación asociado a cada reporte.
$sql = "SELECT m.*, h.numero 
        FROM mantenimientos m 
        JOIN habitaciones h ON m.id_habitacion = h.id_habitacion 
        ORDER BY m.fecha_inicio DESC";
$mantenimientos = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// 2. Selección de habitaciones elegibles para reporte de daños
// Se filtran habitaciones disponibles o que ya se encuentran en mantenimiento (para reportes adicionales).
$habitaciones = $pdo->query("SELECT * FROM habitaciones WHERE estado = 'disponible' OR estado = 'mantenimiento'")->fetchAll(PDO::FETCH_ASSOC);

include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    
    <?php if(isset($_GET['mensaje'])): ?>
        <div class="alert alert-dismissible fade show <?php echo strpos($_GET['mensaje'], 'error') === false ? 'alert-success' : 'alert-danger'; ?>">
            <?php 
                switch($_GET['mensaje']) {
                    case 'creado': echo "Incidencia reportada. La habitación ha sido bloqueada."; break;
                    case 'resuelto': echo "Mantenimiento finalizado. La habitación está disponible nuevamente."; break;
                    case 'error_vacio': echo "Error: Faltan datos obligatorios."; break;
                    default: echo "Operación realizada."; break;
                }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark">Control de Mantenimiento</h2>
        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalMant">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> Reportar Daño
        </button>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Habitación</th>
                            <th>Problema Reportado</th>
                            <th>Fecha Inicio</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($mantenimientos as $m): ?>
                        <tr>
                            <td class="fw-bold">Hab <?php echo $m['numero']; ?></td>
                            <td><?php echo $m['descripcion_problema']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($m['fecha_inicio'])); ?></td>
                            <td>
                                <?php if($m['estado'] == 'pendiente'): ?>
                                    <span class="badge bg-danger">Pendiente</span>
                                <?php elseif($m['estado'] == 'en_proceso'): ?>
                                    <span class="badge bg-warning text-dark">En Proceso</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Resuelto</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($m['estado'] != 'resuelto'): ?>
                                    <a href="controladores/MantenimientoControlador.php?accion=finalizar&id=<?php echo $m['id_mantenimiento']; ?>" 
                                       class="btn btn-sm btn-success btn-finalizar">
                                        <i class="fa-solid fa-check me-1"></i> Finalizar / Liberar
                                    </a>
                                <?php else: ?>
                                    <small class="text-muted">
                                        <i class="fa-solid fa-calendar-check"></i> 
                                        Fin: <?php echo date('d/m/Y', strtotime($m['fecha_fin'])); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMant" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Reportar Avería</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="controladores/MantenimientoControlador.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="guardar">
                    
                    <div class="mb-3">
                        <label class="form-label">Habitación Afectada</label>
                        <select class="form-select" name="id_habitacion" required>
                            <option value="">Seleccione...</option>
                            <?php foreach($habitaciones as $h): ?>
                                <option value="<?php echo $h['id_habitacion']; ?>">
                                    Hab <?php echo $h['numero']; ?> (<?php echo ucfirst($h['estado']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Al reportar, la habitación pasará a estado "Mantenimiento".</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción del Problema</label>
                        <textarea class="form-control" name="descripcion" rows="3" required placeholder="Ej: Aire acondicionado gotea, TV no enciende..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Registrar Incidencia</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'vistas/plantillas/footer.php'; ?>

<script>
// Gestión del DOM para el Modal
// Reubicación del elemento modal al final del <body> para evitar conflictos de apilamiento (z-index) 
// y asegurar su correcta visualización sobre otros elementos de la interfaz.
var modalHTML = document.getElementById('modalMant');
if (modalHTML) {
    document.body.appendChild(modalHTML);
}

window.addEventListener('load', function() {
    
    // 1. Confirmación de Finalización de Mantenimiento
    // Intercepción del evento click para solicitar confirmación crítica del usuario,
    // ya que esta acción cambiará el estado de la habitación a 'Disponible'.
    $(document).on('click', '.btn-finalizar', function(e) {
        e.preventDefault();
        var link = $(this).attr('href');
        
        Swal.fire({
            title: '¿Finalizar Reparación?',
            text: "La habitación quedará DISPONIBLE para nuevas reservas.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754', // Color semántico: Success (Verde)
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, liberar habitación',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = link;
            }
        });
    });

    // 2. Limpieza de formulario al cerrar modal
    $('#modalMant').on('hidden.bs.modal', function () {
        $('form')[0].reset();
    });

});
</script>