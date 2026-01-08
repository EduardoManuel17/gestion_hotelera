<?php
/**
 * usuarios.php
 * Vista de administración de cuentas de usuario y control de acceso.
 * Acceso restringido exclusivamente a usuarios con rol de 'Administrador'.
 */

// Validación de Seguridad (RBAC - Role Based Access Control)
// Si la sesión no define un rol o este no es 'admin', se fuerza la redirección vía JS.
if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] != 'admin') {
    echo "<script>window.location.href='index.php?pagina=dashboard';</script>";
    exit;
}

// Recuperación del listado completo de usuarios del sistema
$usuarios = $pdo->query("SELECT * FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);

include 'vistas/plantillas/header.php';
include 'vistas/plantillas/sidebar.php';
?>

<div class="container-fluid">
    
    <?php if(isset($_GET['mensaje'])): ?>
        <div class="alert alert-dismissible fade show <?php echo strpos($_GET['mensaje'], 'error') === false ? 'alert-success' : 'alert-danger'; ?>">
            <?php 
                switch($_GET['mensaje']) {
                    case 'creado': echo "Usuario registrado correctamente."; break;
                    case 'editado': echo "Datos del usuario actualizados."; break;
                    case 'eliminado': echo "Usuario eliminado del sistema."; break;
                    case 'error_duplicado': echo "Error: El email ya está en uso."; break;
                    case 'error_historial': echo "No se puede eliminar: El usuario tiene registros asociados (Reservas/Ventas)."; break;
                    default: echo "Operación realizada."; break;
                }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark">Gestión de Personal</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalUsuario" onclick="limpiarFormulario()">
            <i class="fa-solid fa-user-shield me-2"></i> Nuevo Usuario
        </button>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($usuarios as $user): ?>
                            <tr>
                                <td><?php echo $user['nombre'] . ' ' . $user['apellido']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td>
                                    <?php if($user['rol'] == 'admin'): ?>
                                        <span class="badge bg-danger">Administrador</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Recepcionista</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo ($user['estado'] == 1) ? '<span class="text-success fw-bold">Activo</span>' : '<span class="text-muted">Inactivo</span>'; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning btn-editar" 
                                            data-id="<?php echo $user['id_usuario']; ?>"
                                            data-nombre="<?php echo $user['nombre']; ?>"
                                            data-apellido="<?php echo $user['apellido']; ?>"
                                            data-email="<?php echo $user['email']; ?>"
                                            data-rol="<?php echo $user['rol']; ?>"
                                            data-estado="<?php echo $user['estado']; ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalUsuario">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    
                                    <?php if($user['id_usuario'] != $_SESSION['usuario_id']): ?>
                                    <a href="controladores/UsuarioControlador.php?accion=eliminar&id=<?php echo $user['id_usuario']; ?>" 
                                       class="btn btn-sm btn-danger btn-eliminar">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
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

<div class="modal fade" id="modalUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tituloModal">Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="controladores/UsuarioControlador.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" id="id_usuario" name="id_usuario" value="">
                    <input type="hidden" name="accion" value="guardar">

                    <div class="row mb-3">
                        <div class="col">
                            <label>Nombre *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        <div class="col">
                            <label>Apellido *</label>
                            <input type="text" class="form-control" id="apellido" name="apellido" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Email *</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label>Contraseña <small class="text-muted" id="msgPass">(Requerida para nuevos)</small></label>
                        <input type="password" class="form-control" id="password" name="password">
                    </div>
                    <div class="row mb-3">
                        <div class="col">
                            <label>Rol</label>
                            <select class="form-select" id="rol" name="rol">
                                <option value="recepcionista">Recepcionista</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                        <div class="col">
                            <label>Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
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
    var modalHTML = document.getElementById('modalUsuario');
    if (modalHTML) {
        document.body.appendChild(modalHTML);
    }

    /**
     * Función para restablecer el formulario a su estado inicial de "Creación".
     * Configura los campos de contraseña como obligatorios.
     */
    function limpiarFormulario() {
        document.getElementById('tituloModal').innerText = 'Nuevo Usuario';
        document.querySelector('form').reset();
        document.getElementById('id_usuario').value = '';
        document.getElementById('password').required = true;
        document.getElementById('msgPass').innerText = '(Requerida)';
    }

    // Inicialización de eventos tras la carga completa
    window.addEventListener('load', function() {
        
        // 1. EVENTO EDITAR
        // Se utiliza delegación de eventos para soportar elementos dinámicos.
        $(document).on('click', '.btn-editar', function() {
            document.getElementById('tituloModal').innerText = 'Editar Usuario';
            document.getElementById('id_usuario').value = $(this).data('id');
            document.getElementById('nombre').value = $(this).data('nombre');
            document.getElementById('apellido').value = $(this).data('apellido');
            document.getElementById('email').value = $(this).data('email');
            document.getElementById('rol').value = $(this).data('rol');
            document.getElementById('estado').value = $(this).data('estado');
            
            // En modo edición, la contraseña es opcional (solo se cambia si se rellena)
            document.getElementById('password').required = false;
            document.getElementById('msgPass').innerText = '(Dejar en blanco para mantener la actual)';
        });

        // 2. EVENTO CIERRE MODAL
        $('#modalUsuario').on('hidden.bs.modal', function () {
            limpiarFormulario();
        });
        
        // 3. EVENTO ELIMINAR (Confirmación)
        $(document).on('click', '.btn-eliminar', function(e) {
            e.preventDefault();
            var link = $(this).attr('href');
            
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Se eliminará el acceso de este usuario.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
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