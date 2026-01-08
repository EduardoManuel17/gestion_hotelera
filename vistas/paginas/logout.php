<?php
/**
 * logout.php
 * Módulo de cierre de sesión.
 * Se encarga de limpiar las variables de sesión, invalidar la cookie de identificación
 * y redirigir al usuario a la pantalla de acceso.
 */

// Inicialización de la sesión para tener acceso a sus parámetros actuales
session_start();

// 1. Limpieza del array de variables de sesión
$_SESSION = array();

// 2. Destrucción completa de la sesión en el servidor
session_destroy();

// 3. Invalidación de la cookie de sesión en el navegador del cliente.
// Es una buena práctica de seguridad para asegurar que el ID de sesión no sea reutilizable.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Redirección al formulario de inicio de sesión
header("Location: index.php?pagina=login");
exit;
?>