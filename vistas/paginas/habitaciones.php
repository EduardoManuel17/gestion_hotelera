<?php
// Recuperación del inventario de habitaciones
// Se utiliza INNER JOIN para obtener detalles de la categoría (nombre y tarifa) asociados a cada habitación.
$sql = "SELECT h.*, c.nombre as categoria_nombre, c.tarifa_base 
        FROM habitaciones h 
        INNER JOIN categorias c ON h.id_categoria = c.id_categoria";
$stmt = $pdo->query($sql);
$habitaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recuperación del catálogo de categorías para poblar selectores en formularios
$stmtCat = $pdo->query("SELECT * FROM categorias");
$categorias = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-gray-800">Gestión de Habitaciones</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalHabitacion" onclick="limpiarFormulario()">
            <i class="fa-solid fa-plus"></i> Nueva Habitación
        </button>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead class="table-dark">
                        <tr>
                            <th>Foto</th>
                            <th>Número</th>
                            <th>Categoría</th>
                            <th>Piso</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($habitaciones as $hab): ?>
                        <tr>
                            <td class="text-center">
                                <img src="recursos/img/habitaciones/<?php echo $hab['imagen']; ?>" 
                                     alt="Hab <?php echo $hab['numero']; ?>" 
                                     class="img-thumbnail" 
                                     style="width: 80px; height: 60px; object-fit: cover;">
                            </td>
                            <td><?php echo $hab['numero']; ?></td>
                            <td><?php echo $hab['categoria_nombre']; ?> ($<?php echo $hab['tarifa_base']; ?>)</td>
                            <td><?php echo $hab['piso']; ?></td>
                            <td>
                                <?php 
                                    // Asignación dinámica de clases CSS según el estado
                                    $clase = 'secondary';
                                    if($hab['estado']=='disponible') $clase='success';
                                    if($hab['estado']=='ocupada') $clase='danger';
                                    if($hab['estado']=='limpieza') $clase='warning';
                                    if($hab['estado']=='mantenimiento') $clase='dark';
                                ?>
                                <span class="badge bg-<?php echo $clase; ?>"><?php echo ucfirst($hab['estado']); ?></span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" 
                                        onclick="editarHabitacion(<?php echo htmlspecialchars(json_encode($hab)); ?>)">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <a href="controladores/HabitacionControlador.php?accion=eliminar&id=<?php echo $hab['id_habitacion']; ?>" 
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

<div class="modal fade" id="modalHabitacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tituloModal">Nueva Habitación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="controladores/HabitacionControlador.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="guardar">
                    <input type="hidden" name="id_habitacion" id="id_habitacion">

                    <div class="mb-3">
                        <label class="form-label">Número:</label>
                        <input type="text" name="numero" id="numero" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Categoría:</label>
                        <select name="id_categoria" id="id_categoria" class="form-select" required>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id_categoria']; ?>">
                                    <?php echo $cat['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Piso:</label>
                            <input type="number" name="piso" id="piso" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Estado:</label>
                            <select name="estado" id="estado" class="form-select">
                                <option value="disponible">Disponible</option>
                                <option value="ocupada">Ocupada</option>
                                <option value="limpieza">Limpieza</option>
                                <option value="mantenimiento">Mantenimiento</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Imagen (Opcional):</label>
                        <input type="file" name="imagen" class="form-control" accept="image/*">
                        <small class="text-muted">Deja vacío para mantener la actual.</small>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Manipulación del DOM para Modales
// Se reubica el modal al final del documento para asegurar la correcta superposición (z-index) sobre otros elementos.
var modalHTML = document.getElementById('modalHabitacion');
if (modalHTML) {
    document.body.appendChild(modalHTML);
}

// Funciones de gestión de estado del formulario
function limpiarFormulario() {
    document.getElementById('tituloModal').innerText = 'Nueva Habitación';
    document.getElementById('id_habitacion').value = '';
    document.getElementById('numero').value = '';
    document.getElementById('piso').value = '';
    document.getElementById('estado').value = 'disponible';
    
    // Reinicio del selector de categoría al primer elemento
    var selectCat = document.getElementById('id_categoria');
    if(selectCat.options.length > 0) selectCat.selectedIndex = 0;
}

function editarHabitacion(datos) {
    // Instanciación y visualización del modal mediante la API de Bootstrap 5
    var myModal = new bootstrap.Modal(document.getElementById('modalHabitacion'));
    myModal.show();

    // Mapeo de datos del objeto JSON a los campos del formulario
    document.getElementById('tituloModal').innerText = 'Editar Habitación';
    document.getElementById('id_habitacion').value = datos.id_habitacion;
    document.getElementById('numero').value = datos.numero;
    document.getElementById('piso').value = datos.piso;
    document.getElementById('estado').value = datos.estado;
    document.getElementById('id_categoria').value = datos.id_categoria;
}

// Inicialización de eventos globales tras la carga de librerías externas
window.addEventListener('load', function() {
    
    // Intercepción del evento de eliminación para confirmación segura via SweetAlert
    $(document).on('click', '.btn-eliminar', function(e) {
        e.preventDefault();
        var link = $(this).attr('href');
        
        Swal.fire({
            title: '¿Estás seguro?',
            text: "No podrás revertir esto.",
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

<?php include 'vistas/plantillas/footer.php'; ?>