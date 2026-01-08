<?php
/**
 * register.php
 * Vista de registro de nuevos usuarios.
 * Proporciona el formulario para la creación de cuentas y selección de roles de acceso.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Gestión Hotelera</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #2c3e50;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .register-card {
            width: 100%;
            max-width: 500px;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>

    <div class="register-card">
        <div class="text-center mb-4">
            <h2 class="text-dark">Crear Cuenta</h2>
            <p class="text-muted">Proyecto Escolar</p>
        </div>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert alert-danger text-center">
                <?php 
                    // Mapeo de errores de validación provenientes del controlador
                    if($_GET['error'] == 'vacio') echo "Todos los campos son obligatorios.";
                    if($_GET['error'] == 'duplicado') echo "El correo electrónico ya está registrado.";
                ?>
            </div>
        <?php endif; ?>

        <form action="controladores/AuthControlador.php" method="POST">
            <input type="hidden" name="accion" value="registro">
            
            <div class="row mb-3">
                <div class="col">
                    <label class="form-label">Nombre</label>
                    <input type="text" class="form-control" name="nombre" required>
                </div>
                <div class="col">
                    <label class="form-label">Apellido</label>
                    <input type="text" class="form-control" name="apellido" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-control" name="password" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Rol (Solo para pruebas)</label>
                <select class="form-select" name="rol">
                    <option value="admin">Administrador</option>
                    <option value="recepcionista">Recepcionista</option>
                </select>
                <div class="form-text">Elige "Admin" para tener acceso total.</div>
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg">Registrarse</button>
            </div>
        </form>
        
        <div class="mt-3 text-center">
            <a href="index.php?pagina=login" class="text-decoration-none">¿Ya tienes cuenta? Inicia sesión</a>
        </div>
    </div>

</body>
</html>