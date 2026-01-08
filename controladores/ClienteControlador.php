<?php
/**
 * ClienteControlador.php
 * Controlador encargado de la gestión de clientes (huéspedes).
 * Maneja las operaciones CRUD: Insertar, Editar y Eliminar registros.
 */

session_start();
require_once '../config/conexion.php';

// Verificación de sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php?pagina=login");
    exit;
}

// =======================================================
// 1. PROCESAMIENTO DE SOLICITUDES POST (Crear / Editar)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    if ($_POST['accion'] === 'guardar') {
        // Obtención de datos enviados desde el formulario
        $id_cliente = isset($_POST['id_cliente']) ? $_POST['id_cliente'] : '';
        $nombre     = trim($_POST['nombre']);
        $apellido   = trim($_POST['apellido']);
        $documento  = trim($_POST['documento']); // Documento de identidad (DNI, Pasaporte, etc.)
        $telefono   = trim($_POST['telefono']);
        $email      = trim($_POST['email']);
        $direccion  = trim($_POST['direccion']);

        // Validación de campos obligatorios
        if (empty($nombre) || empty($apellido) || empty($documento)) {
            header("Location: ../index.php?pagina=clientes&mensaje=error_vacio");
            exit;
        }

        try {
            if (empty($id_cliente)) {
                // Caso: Inserción de un nuevo cliente
                $sql = "INSERT INTO clientes (nombre, apellido, documento, telefono, email, direccion) 
                        VALUES (:nombre, :apellido, :documento, :telefono, :email, :direccion)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre'    => $nombre,
                    ':apellido'  => $apellido,
                    ':documento' => $documento,
                    ':telefono'  => $telefono,
                    ':email'     => $email,
                    ':direccion' => $direccion
                ]);

                header("Location: ../index.php?pagina=clientes&mensaje=creado");

            } else {
                // Caso: Actualización de un cliente existente
                $sql = "UPDATE clientes 
                        SET nombre = :nombre, apellido = :apellido, documento = :documento, 
                            telefono = :telefono, email = :email, direccion = :direccion
                        WHERE id_cliente = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre'    => $nombre,
                    ':apellido'  => $apellido,
                    ':documento' => $documento,
                    ':telefono'  => $telefono,
                    ':email'     => $email,
                    ':direccion' => $direccion,
                    ':id'        => $id_cliente
                ]);

                header("Location: ../index.php?pagina=clientes&mensaje=editado");
            }

        } catch (PDOException $e) {
            // Manejo de Error 23000: Violación de restricción de integridad (Clave duplicada)
            // Generalmente ocurre si se intenta registrar un documento que ya existe en el sistema.
            if ($e->getCode() == 23000) {
                header("Location: ../index.php?pagina=clientes&mensaje=error_duplicado");
            } else {
                // Error general del sistema
                header("Location: ../index.php?pagina=clientes&mensaje=error_sistema");
            }
        }
        exit;
    }
}

// =======================================================
// 2. PROCESAMIENTO DE SOLICITUDES GET (Eliminar)
// =======================================================
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
    
    $id_cliente = $_GET['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id_cliente = :id");
        $stmt->execute([':id' => $id_cliente]);

        header("Location: ../index.php?pagina=clientes&mensaje=eliminado");

    } catch (PDOException $e) {
        // Manejo de Error 23000: Violación de restricción de clave foránea (Integridad Referencial)
        // Impide eliminar clientes que tienen historial de reservas o pagos asociados.
        if ($e->getCode() == 23000) {
            header("Location: ../index.php?pagina=clientes&mensaje=error_historial");
        } else {
            header("Location: ../index.php?pagina=clientes&mensaje=error_sistema");
        }
    }
    exit;
}

// Redirección predeterminada si se accede al archivo directamente
header("Location: ../index.php?pagina=clientes");
exit;
?>