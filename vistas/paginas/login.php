<?php
/**
 * login.php
 * Vista de inicio de sesión del sistema.
 * Proporciona la interfaz para la autenticación de usuarios y retroalimentación de estado.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gestión Hotelera</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="recursos/css/style.css">
    
    <style>
        body {
            background-color: #2c3e50; /* Color de fondo corporativo */
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2); /* Sombra suave para efecto de elevación */
        }
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-header h2 {
            color: #2c3e50;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <h2>Gestion Hotel</h2>
            <p class="text-muted">Inicia sesión para continuar</p>
        </div>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert alert-danger text-center">
                <?php 
                    // Mapeo de códigos de error a mensajes legibles
                    if($_GET['error'] == 'credenciales') echo "Usuario o contraseña incorrectos.";
                    if($_GET['error'] == 'inactivo') echo "El usuario está desactivado.";
                    if($_GET['error'] == 'vacio') echo "Por favor llena todos los campos.";
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['mensaje']) && $_GET['mensaje'] == 'registrado'): ?>
            <div class="alert alert-success text-center">
                ¡Cuenta creada! Ya puedes ingresar.
            </div>
        <?php endif; ?>

        <form action="controladores/AuthControlador.php" method="POST">
            <input type="hidden" name="accion" value="login">
            
            <div class="mb-3">
                <label for="email" class="form-label">Correo Electrónico</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="admin@hotel.com" required autofocus>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="******" required>
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">Ingresar</button>
            </div>
        </form>
        
        <div class="mt-3 text-center">
            <a href="index.php?pagina=register" class="text-decoration-none">¿No tienes cuenta? Regístrate aquí</a>
        </div>

        <div class="mt-4 text-center">
            <small class="text-muted">Proyecto Escolar &copy; <?php echo date('Y'); ?></small>
        </div>
    </div>

</body>
</html>