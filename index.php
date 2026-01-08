<?php
/**
 * index.php
 * Controlador Frontal (Front Controller).
 * Punto de entrada único de la aplicación que centraliza el manejo de sesiones,
 * la conexión a base de datos y el enrutamiento de vistas.
 */

// 1. Inicialización de buffer de salida y sesión
ob_start();
session_start();

// 2. Inclusión de configuración global (Conexión BD)
// Disponible para todas las vistas cargadas a través de este controlador.
require_once 'config/conexion.php';

// 3. Definición de ruta base para las vistas
$ruta_vistas = 'vistas/paginas/';

// 4. Lógica de Enrutamiento
if (isset($_GET['pagina'])) {
    $pagina = $_GET['pagina'];
    
    // Lista blanca (Whitelist) de rutas permitidas.
    // Medida de seguridad para prevenir inclusión de archivos no autorizados (LFI).
    $paginas_permitidas = [
        'login', 
        'register',
        'dashboard', 
        'usuarios', 
        'habitaciones', 
        'clientes', 
        'reservas', 
        'servicios',
        'consumos',
        'reportes',
        'mantenimiento',
        'logout'
    ];

    if (in_array($pagina, $paginas_permitidas)) {
        
        // Redirección preventiva:
        // Si el usuario ya tiene sesión activa e intenta acceder a login/registro, se redirige al dashboard.
        if (($pagina === 'login' || $pagina === 'register') && isset($_SESSION['usuario_id'])) {
            header("Location: index.php?pagina=dashboard");
            exit;
        }

        // Control de Acceso (ACL):
        // Si NO hay sesión activa Y la página solicitada requiere autenticación (no es login ni register),
        // se fuerza el inicio de sesión.
        if (!isset($_SESSION['usuario_id']) && $pagina !== 'login' && $pagina !== 'register') {
            include $ruta_vistas . 'login.php';
        } else {
            // Despacho de la vista solicitada si el archivo físico existe.
            if (file_exists($ruta_vistas . $pagina . '.php')) {
                include $ruta_vistas . $pagina . '.php';
            } else {
                // Manejo de error 404 (Recurso no encontrado)
                echo "<div style='text-align:center; margin-top:50px;'>
                        <h1>Error 404</h1>
                        <p>La página solicitada no existe o ha sido movida.</p>
                        <a href='index.php'>Volver al inicio</a>
                      </div>";
            }
        }
    } else {
        // Rutas no permitidas: Redirección segura según estado de sesión.
        if (isset($_SESSION['usuario_id'])) {
            include $ruta_vistas . 'dashboard.php';
        } else {
            include $ruta_vistas . 'login.php';
        }
    }

} else {
    // 5. Carga predeterminada (Raíz del sitio)
    // Redirecciona según el estado de la sesión (Login vs Dashboard).
    if (isset($_SESSION['usuario_id'])) {
        include $ruta_vistas . 'dashboard.php';
    } else {
        include $ruta_vistas . 'login.php';
    }
}

// Envío del buffer de salida
ob_end_flush();
?>