<?php
/**
 * AuthControlador.php
 * Controlador encargado de la gestión de autenticación.
 * Procesa las solicitudes de inicio de sesión (Login) y registro de nuevos usuarios.
 */

session_start();
require_once '../config/conexion.php'; 

// Verificación del método de solicitud y la acción requerida
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    // =======================================================
    // 1. PROCESO DE INICIO DE SESIÓN (LOGIN)
    // =======================================================
    if ($_POST['accion'] === 'login') {
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        // Validación de campos obligatorios
        if (empty($email) || empty($password)) {
            header("Location: ../index.php?error=vacio");
            exit;
        }

        try {
            // Consulta de usuario por correo electrónico
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificación de existencia del usuario
            if ($usuario) {
                // Validación de contraseña comparando el hash almacenado
                if (password_verify($password, $usuario['password'])) {
                    
                    // Validación del estado de la cuenta (Debe estar activo)
                    if ($usuario['estado'] == 0) {
                        header("Location: ../index.php?error=inactivo");
                        exit;
                    }

                    // Autenticación exitosa: Inicialización de variables de sesión
                    $_SESSION['usuario_id'] = $usuario['id_usuario'];
                    $_SESSION['usuario_nombre'] = $usuario['nombre'] . ' ' . $usuario['apellido'];
                    $_SESSION['usuario_rol'] = $usuario['rol'];

                    // Redireccionamiento al Panel de Control (Dashboard)
                    header("Location: ../index.php?pagina=dashboard");
                    exit;

                } else {
                    // Contraseña incorrecta
                    header("Location: ../index.php?error=credenciales");
                    exit;
                }
            } else {
                // Usuario no registrado en el sistema
                header("Location: ../index.php?error=credenciales");
                exit;
            }

        } catch (PDOException $e) {
            die("Error crítico en el sistema: " . $e->getMessage());
        }
    }
    
    // =======================================================
    // 2. PROCESO DE REGISTRO DE USUARIOS
    // =======================================================
    elseif ($_POST['accion'] === 'registro') {
        $nombre = trim($_POST['nombre']);
        $apellido = trim($_POST['apellido']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $rol = $_POST['rol']; // Roles permitidos: admin o recepcionista

        // Validación de campos vacíos con redirección a la vista de registro
        if (empty($nombre) || empty($email) || empty($password)) {
            header("Location: ../index.php?pagina=register&error=vacio");
            exit;
        }

        try {
            // Verificación de duplicidad de correo electrónico
            $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                header("Location: ../index.php?pagina=register&error=duplicado");
                exit;
            }

            // Generación de hash seguro para la contraseña
            $pass_hash = password_hash($password, PASSWORD_DEFAULT);

            // Inserción del nuevo usuario en la base de datos
            $sql = "INSERT INTO usuarios (nombre, apellido, email, password, rol, estado) 
                    VALUES (:nombre, :apellido, :email, :pass, :rol, 1)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre' => $nombre,
                ':apellido' => $apellido,
                ':email' => $email,
                ':pass' => $pass_hash,
                ':rol' => $rol
            ]);

            // Redireccionamiento al login tras registro exitoso
            header("Location: ../index.php?pagina=login&mensaje=registrado");
            exit;

        } catch (PDOException $e) {
            // Manejo de excepciones en el proceso de registro
            die("Error al registrar usuario: " . $e->getMessage());
        }
    }

} else {
    // Redirección por acceso no autorizado o método incorrecto
    header("Location: ../index.php");
    exit;
}
?>