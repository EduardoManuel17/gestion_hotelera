<?php
/**
 * Configuración de conexión a la Base de Datos.
 * Utiliza PDO para asegurar compatibilidad y seguridad.
 */

// Parámetros de conexión
$host     = 'localhost';
$dbname   = 'gestion_hotelera'; // Nombre de la base de datos definida en el esquema
$username = 'root';             // Usuario del gestor de base de datos
$password = '';                 // Contraseña de acceso
$charset  = 'utf8mb4';          // Codificación de caracteres (UTF-8)

// Definición del DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

// Configuración de opciones de PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Habilitar excepciones para manejo de errores
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Obtener resultados como arrays asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Deshabilitar emulación de sentencias preparadas
];

try {
    // Inicialización de la conexión
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // La conexión se ha establecido correctamente.

} catch (PDOException $e) {
    // Manejo de errores de conexión
    die("Error crítico de conexión: " . $e->getMessage());
}
?>