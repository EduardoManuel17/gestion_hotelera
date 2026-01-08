<?php
/**
 * ConsumoControlador.php
 * Controlador para la gestión de consumos y cargos adicionales (Room Service, Minibar, etc.).
 * Maneja el registro, modificación y eliminación de cargos asociados a las reservas.
 */

session_start();
require_once '../config/conexion.php';

// Verificación de autenticación de usuario
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php?pagina=login");
    exit;
}

// =======================================================
// 1. PROCESAMIENTO DE SOLICITUDES POST (Creación y Edición)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    // -------------------------------------------------------
    // Caso: Registro de nuevo consumo asociado a una reserva
    // -------------------------------------------------------
    if ($_POST['accion'] === 'guardar_consumo') {
        
        $id_reserva  = $_POST['id_reserva'];
        $id_servicio = $_POST['id_servicio'];
        $cantidad    = intval($_POST['cantidad']);

        // Validación de datos obligatorios y consistencia numérica
        if (empty($id_reserva) || empty($id_servicio) || $cantidad < 1) {
            header("Location: ../index.php?pagina=reservas&mensaje=error_vacio");
            exit;
        }

        try {
            // Consulta del precio actual del servicio en base de datos para evitar alteraciones desde el cliente
            $stmt = $pdo->prepare("SELECT precio FROM servicios WHERE id_servicio = :id");
            $stmt->execute([':id' => $id_servicio]);
            $servicio = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$servicio) {
                header("Location: ../index.php?pagina=reservas&mensaje=error_sistema");
                exit;
            }

            $precio_unitario = $servicio['precio'];
            
            // Cálculo del costo total
            $total_calculado = $precio_unitario * $cantidad;

            // Inserción del registro en la base de datos
            $sql = "INSERT INTO consumos (id_reserva, id_servicio, cantidad, total_consumo, fecha_consumo) 
                    VALUES (:id_reserva, :id_servicio, :cantidad, :total_consumo, NOW())";
            
            $stmtInsert = $pdo->prepare($sql);
            $stmtInsert->execute([
                ':id_reserva'    => $id_reserva,
                ':id_servicio'   => $id_servicio,
                ':cantidad'      => $cantidad,
                ':total_consumo' => $total_calculado
            ]);

            header("Location: ../index.php?pagina=reservas&mensaje=creado");

        } catch (PDOException $e) {
            header("Location: ../index.php?pagina=reservas&mensaje=error_sistema");
        }
        exit;
    }

    // -------------------------------------------------------
    // Caso: Actualización de cantidad (Edición desde Historial)
    // -------------------------------------------------------
    if ($_POST['accion'] === 'editar_cantidad') {
        $id_consumo = $_POST['id_consumo'];
        $nueva_cantidad = intval($_POST['cantidad']);

        // Validación de cantidad mínima
        if ($nueva_cantidad < 1) {
            header("Location: ../index.php?pagina=consumos&mensaje=error_vacio");
            exit;
        }

        try {
            // Obtención de datos del servicio original para recalcular el costo
            $sqlInfo = "SELECT c.id_servicio, s.precio 
                        FROM consumos c 
                        JOIN servicios s ON c.id_servicio = s.id_servicio 
                        WHERE c.id_consumo = :id";
            $stmt = $pdo->prepare($sqlInfo);
            $stmt->execute([':id' => $id_consumo]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($info) {
                // Recálculo del total con la nueva cantidad
                $nuevo_total = $info['precio'] * $nueva_cantidad;

                // Actualización del registro
                $sqlUpd = "UPDATE consumos SET cantidad = :cant, total_consumo = :total WHERE id_consumo = :id";
                $stmtUpd = $pdo->prepare($sqlUpd);
                $stmtUpd->execute([
                    ':cant' => $nueva_cantidad,
                    ':total' => $nuevo_total,
                    ':id' => $id_consumo
                ]);

                header("Location: ../index.php?pagina=consumos&mensaje=editado");
            } else {
                header("Location: ../index.php?pagina=consumos&mensaje=error");
            }
        } catch (PDOException $e) {
            header("Location: ../index.php?pagina=consumos&mensaje=error_sistema");
        }
        exit;
    }
}

// =======================================================
// 2. PROCESAMIENTO DE SOLICITUDES GET (Eliminación)
// =======================================================
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
    $id_consumo = $_GET['id'];
    
    try {
        // Eliminación física del registro
        $stmt = $pdo->prepare("DELETE FROM consumos WHERE id_consumo = :id");
        $stmt->execute([':id' => $id_consumo]);
        
        // Redirección tras eliminación exitosa
        header("Location: ../index.php?pagina=consumos&mensaje=eliminado");
    } catch (PDOException $e) {
        header("Location: ../index.php?pagina=consumos&mensaje=error");
    }
    exit;
}

// Redirección por defecto si no se especifica una acción válida
header("Location: ../index.php?pagina=reservas");
exit;
?>