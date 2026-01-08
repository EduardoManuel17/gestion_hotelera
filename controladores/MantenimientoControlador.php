<?php
/**
 * MantenimientoControlador.php
 * Controlador para la gestión del ciclo de vida de mantenimiento y limpieza.
 * Maneja el reporte de incidencias y la liberación de habitaciones mediante transacciones.
 */

session_start();
require_once '../config/conexion.php';

// Verificación de sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php?pagina=login");
    exit;
}

// =======================================================
// 1. PROCESAMIENTO DE SOLICITUDES POST (Nuevo Reporte)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    
    $id_hab = $_POST['id_habitacion'];
    $desc   = trim($_POST['descripcion']);

    // Validación de campos obligatorios
    if (empty($id_hab) || empty($desc)) {
        header("Location: ../index.php?pagina=mantenimiento&mensaje=error_vacio");
        exit;
    }

    try {
        // Inicio de transacción para asegurar integridad de datos
        // Se deben ejecutar ambas consultas (Insertar historial y Actualizar estado) o ninguna.
        $pdo->beginTransaction();

        // 1. Creación de registro en historial de mantenimientos
        $sql = "INSERT INTO mantenimientos (id_habitacion, descripcion_problema, estado) 
                VALUES (:id_hab, :desc, 'pendiente')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_hab' => $id_hab, ':desc' => $desc]);

        // 2. Bloqueo de la habitación (Cambio de estado a 'mantenimiento')
        $sqlHab = "UPDATE habitaciones SET estado = 'mantenimiento' WHERE id_habitacion = :id_hab";
        $stmtHab = $pdo->prepare($sqlHab);
        $stmtHab->execute([':id_hab' => $id_hab]);

        // Confirmación de la transacción
        $pdo->commit();
        header("Location: ../index.php?pagina=mantenimiento&mensaje=creado");

    } catch (Exception $e) {
        // Reversión de cambios en caso de error
        $pdo->rollBack();
        header("Location: ../index.php?pagina=mantenimiento&mensaje=error_sistema");
    }
    exit;
}

// =======================================================
// 2. PROCESAMIENTO DE SOLICITUDES GET (Finalizar Reparación)
// =======================================================
if (isset($_GET['accion']) && $_GET['accion'] === 'finalizar' && isset($_GET['id'])) {
    
    $id_mant = $_GET['id'];
    $fecha   = date('Y-m-d H:i:s');

    try {
        // Inicio de transacción
        $pdo->beginTransaction();

        // Verificación de seguridad: Obtención del ID de habitación asociado al ticket
        // Se consulta directamente la base de datos para evitar manipulaciones externas.
        $stmtCheck = $pdo->prepare("SELECT id_habitacion FROM mantenimientos WHERE id_mantenimiento = :id");
        $stmtCheck->execute([':id' => $id_mant]);
        $id_hab = $stmtCheck->fetchColumn();

        if ($id_hab) {
            // 1. Cierre del ticket de mantenimiento (Estado 'resuelto')
            $sql = "UPDATE mantenimientos SET estado = 'resuelto', fecha_fin = :fecha 
                    WHERE id_mantenimiento = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':fecha' => $fecha, ':id' => $id_mant]);

            // 2. Liberación de la habitación (Retorno a estado 'disponible')
            $sqlHab = "UPDATE habitaciones SET estado = 'disponible' WHERE id_habitacion = :id_hab";
            $stmtHab = $pdo->prepare($sqlHab);
            $stmtHab->execute([':id_hab' => $id_hab]);

            // Confirmación de la transacción
            $pdo->commit();
            header("Location: ../index.php?pagina=mantenimiento&mensaje=resuelto");
        } else {
            // El registro de mantenimiento no fue encontrado
            $pdo->rollBack();
            header("Location: ../index.php?pagina=mantenimiento&mensaje=error_sistema");
        }

    } catch (Exception $e) {
        // Reversión de cambios en caso de error
        $pdo->rollBack();
        header("Location: ../index.php?pagina=mantenimiento&mensaje=error_sistema");
    }
    exit;
}

// Redirección predeterminada
header("Location: ../index.php?pagina=mantenimiento");
exit;
?>