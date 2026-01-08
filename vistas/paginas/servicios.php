<?php
/**
 * servicios.php
 * Vista de administración del catálogo de servicios y productos.
 * Permite listar, crear, editar y eliminar ítems que pueden ser consumidos por los huéspedes.
 */

// 1. Recuperación del inventario de servicios
// Se ordenan alfabéticamente para facilitar la búsqueda visual.
$sql = "SELECT * FROM servicios ORDER BY nombre ASC";
$stmt = $pdo->query($sql);
$servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    
    <?php if(isset($_GET['mensaje'])): ?>
        <div class="alert alert-dismissible fade show <?php echo strpos($_GET['mensaje'], 'error') === false ? 'alert-success' : 'alert-danger'; ?>">
            <?php 
                switch($_GET['mensaje']) {
                    case 'creado': echo "Servicio/Producto agregado al catálogo."; break;
                    case 'editado': echo "Información actualizada correctamente."; break;
                    case 'eliminado': echo "Elemento eliminado del catálogo."; break;
                    case 'error_historial': echo "No se puede eliminar: Este servicio ya ha sido vendido y forma parte del historial."; break;
                    default: echo "Operación realizada."; break;
                }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark">Catálogo de Servicios y Productos</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalServicio" onclick="limpiarFormulario()">
            <i class="fa-solid fa-cart-plus me-2"></i> Nuevo Servicio
        </button>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Foto</th> <th>Nombre</th>
                            <th>Tipo</th>
                            <th>Precio Unitario</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($servicios as $ser): ?>
                            <tr>
                                <td class="text-center">
                                    <?php if(!empty($ser['imagen']) && file_exists("recursos/img/servicios/".$ser['imagen'])): ?>
                                        <img src="recursos/img/servicios/<?php echo $ser['imagen']; ?>" 
                                             alt="Foto" 
                                             class="img-thumbnail" 
                                             style="width: 50px; height: 50px; object-fit: cover;">
                                    <?php else: ?>
                                        <span class="text-muted small"><i class="fa-regular fa-image"></i> N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $ser['nombre']; ?></td>
                                <td>
                                    <?php if($ser['tipo'] == 'servicio'): ?>
                                        <span class="badge bg-info text-dark">Servicio</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Producto</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-success">$<?php echo number_format($ser['precio'], 2); ?></td>
                                
                                <td class="text-center">
                                    <button class="btn btn-sm btn-warning btn-editar" 
                                            data-id="<?php echo $ser['id_servicio']; ?>"
                                            data-nombre="<?php echo $ser['nombre']; ?>"
                                            data-tipo="<?php echo $ser['tipo']; ?>"
                                            data-precio="<?php echo $ser['precio']; ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalServicio">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    
                                    <a href="controladores/ServicioControlador.php?accion=eliminar&id=<?php echo $ser['id_servicio']; ?>" 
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

<div class="modal fade" id="modalServicio" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tituloModal">Nuevo Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="controladores/ServicioControlador.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="id_servicio" name="id_servicio" value="">
                    <input type="hidden" id="accion" name="accion" value="guardar">

                    <div class="mb-3">
                        <label class="form-label">Nombre del Item *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required placeholder="Ej: Coca Cola, Masaje, Tour...">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tipo</label>
                            <select class="form-select" id="tipo" name="tipo">
                                <option value="producto">Producto (Físico)</option>
                                <option value="servicio">Servicio (Intangible)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Precio ($) *</label>
                            <input type="number" step="0.01" class="form-control" id="precio" name="precio" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Imagen (Opcional)</label>
                        <input type="file" name="imagen" class="form-control" accept="image/*">
                        <small class="text-muted">Deja vacío para mantener la actual (si editas).</small>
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

<?php include 'vistas/plantillas/footer.php'; ?>

<script>
    // Gestión del contexto de apilamiento (z-index)
    // Se mueve el modal al final del documento 'body' para evitar conflictos visuales de superposición.
    var modalHTML = document.getElementById('modalServicio');
    if (modalHTML) {
        document.body.appendChild(modalHTML);
    }

    /**
     * Función para restablecer el estado inicial del formulario del modal.
     */
    function limpiarFormulario() {
        document.getElementById('tituloModal').innerText = 'Nuevo Item';
        document.querySelector('form').reset();
        document.getElementById('id_servicio').value = '';
    }

    // Inicialización de escuchas de eventos tras la carga completa
    window.addEventListener('load', function() {
        
        // 1. EVENTO EDITAR: Carga de datos
        // Se utiliza delegación de eventos '$(document).on' para soportar elementos dinámicos (paginación).
        $(document).on('click', '.btn-editar', function() {
            document.getElementById('tituloModal').innerText = 'Editar Item';
            document.getElementById('id_servicio').value = $(this).data('id');
            document.getElementById('nombre').value = $(this).data('nombre');
            document.getElementById('tipo').value = $(this).data('tipo');
            document.getElementById('precio').value = $(this).data('precio');
            
            // Nota: Los input de tipo file no pueden ser pre-cargados por razones de seguridad del navegador.
        });

        // 2. EVENTO CIERRE MODAL: Limpieza automática
        $('#modalServicio').on('hidden.bs.modal', function () {
            limpiarFormulario();
        });

        // 3. EVENTO ELIMINAR: Confirmación
        // Despliegue de alerta SweetAlert para prevenir eliminación accidental.
        $(document).on('click', '.btn-eliminar', function(e) {
            e.preventDefault();
            var link = $(this).attr('href');
            
            Swal.fire({
                title: '¿Estás seguro?',
                text: "¿Eliminar este servicio del catálogo?",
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