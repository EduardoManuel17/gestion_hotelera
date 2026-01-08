<?php
// Consulta a la base de datos para obtener el listado de huéspedes
// Se ordenan de forma descendente para mostrar los registros más recientes primero
$sql = "SELECT * FROM clientes ORDER BY id_cliente DESC";
$stmt = $pdo->query($sql);
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Inclusión de la estructura base del sistema (Header y Sidebar)
include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    
    <?php if(isset($_GET['mensaje'])): ?>
        <div class="alert alert-dismissible fade show <?php echo strpos($_GET['mensaje'], 'error') === false ? 'alert-success' : 'alert-danger'; ?>" role="alert">
            <?php 
                switch($_GET['mensaje']) {
                    case 'creado': echo "Cliente registrado correctamente."; break;
                    case 'editado': echo "Datos del cliente actualizados."; break;
                    case 'eliminado': echo "Cliente eliminado."; break;
                    case 'error_duplicado': echo "Error: El documento ya está registrado en otro cliente."; break;
                    case 'error_historial': echo "No se puede eliminar: El cliente tiene reservas asociadas."; break;
                    default: echo "Operación realizada."; break;
                }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark">Gestión de Huéspedes</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCliente">
            <i class="fa-solid fa-user-plus me-2"></i> Nuevo Cliente
        </button>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Documento</th>
                            <th>Nombre Completo</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($clientes as $cli): ?>
                            <tr>
                                <td class="fw-bold"><?php echo $cli['documento']; ?></td>
                                <td><?php echo $cli['nombre'] . ' ' . $cli['apellido']; ?></td>
                                <td><?php echo $cli['telefono']; ?></td>
                                <td><?php echo $cli['email']; ?></td>
                                
                                <td class="text-center">
                                    <button class="btn btn-sm btn-warning btn-editar" 
                                            data-id="<?php echo $cli['id_cliente']; ?>"
                                            data-nombre="<?php echo $cli['nombre']; ?>"
                                            data-apellido="<?php echo $cli['apellido']; ?>"
                                            data-documento="<?php echo $cli['documento']; ?>"
                                            data-telefono="<?php echo $cli['telefono']; ?>"
                                            data-email="<?php echo $cli['email']; ?>"
                                            data-direccion="<?php echo $cli['direccion']; ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalCliente">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    
                                    <a href="controladores/ClienteControlador.php?accion=eliminar&id=<?php echo $cli['id_cliente']; ?>" 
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

<div class="modal fade" id="modalCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg"> 
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tituloModal">Nuevo Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="controladores/ClienteControlador.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" id="id_cliente" name="id_cliente" value="">
                    <input type="hidden" id="accion" name="accion" value="guardar">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Apellido *</label>
                            <input type="text" class="form-control" id="apellido" name="apellido" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Documento (DNI/Pasaporte) *</label>
                            <input type="text" class="form-control" id="documento" name="documento" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" class="form-control" id="telefono" name="telefono">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea class="form-control" id="direccion" name="direccion" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Datos</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'vistas/plantillas/footer.php'; ?>

<script>
// --- MANEJO DE INTERFAZ Y EVENTOS DEL MODAL ---

// Reubicación del modal en el DOM: 
// Se mueve al final del 'body' para prevenir conflictos de superposición (z-index) con otros elementos.
var modalHTML = document.getElementById('modalCliente');
if (modalHTML) {
    document.body.appendChild(modalHTML);
}

// Inicialización de scripts tras la carga completa de la ventana
window.addEventListener('load', function() {

    // 1. GESTIÓN DE EDICIÓN (Delegación de Eventos)
    // Se utiliza delegación '$(document).on' para garantizar que los eventos funcionen 
    // incluso cuando DataTables redibuja el DOM al cambiar de página.
    $(document).on('click', '.btn-editar', function() {
        // Actualizar título del modal
        $('#tituloModal').text('Editar Cliente');
        
        // Carga de datos en el formulario desde los atributos data-*
        $('#id_cliente').val($(this).data('id'));
        $('#nombre').val($(this).data('nombre'));
        $('#apellido').val($(this).data('apellido'));
        $('#documento').val($(this).data('documento'));
        $('#telefono').val($(this).data('telefono'));
        $('#email').val($(this).data('email'));
        $('#direccion').val($(this).data('direccion'));
    });

    // 2. LIMPIEZA DEL FORMULARIO
    // Evento que resetea el modal al cerrarse para dejarlo listo para un nuevo registro.
    $('#modalCliente').on('hidden.bs.modal', function () {
        $('#tituloModal').text('Nuevo Cliente');
        $('form')[0].reset(); // Limpiar campos visibles
        $('#id_cliente').val(''); // Limpiar ID oculto
    });

    // 3. CONFIRMACIÓN DE ELIMINACIÓN
    // Intercepción del click para mostrar alerta de confirmación (SweetAlert2)
    $(document).on('click', '.btn-eliminar', function(e) {
        e.preventDefault();
        var link = $(this).attr('href');
        
        Swal.fire({
            title: '¿Estás seguro?',
            text: "Se borrará el historial de este cliente.",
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