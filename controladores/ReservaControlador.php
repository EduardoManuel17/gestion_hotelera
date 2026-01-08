<?php
/**
 * ReservaControlador.php
 * Controlador principal para la gestión de reservas.
 * Incluye endpoints JSON para estadísticas y lógica de sincronización con el estado de habitaciones.
 */

session_start();
require_once '../config/conexion.php';

// Verificación de autenticación de usuario
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php?pagina=login");
    exit;
}

// ---------------------------------------------------------
// ENDPOINT: Obtención de datos estadísticos (Formato JSON)
// Utilizado por las gráficas del Dashboard mediante AJAX
// ---------------------------------------------------------
if (isset($_GET['accion']) && $_GET['accion'] === 'estadisticas') {
    
    // 1. Consulta para Gráfica de Estados (Distribución)
    $sqlEstados = "SELECT estado, COUNT(*) as cantidad FROM reservas GROUP BY estado";
    $stmt = $pdo->query($sqlEstados);
    
    $labelsEstados = [];
    $dataEstados = [];
    
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $labelsEstados[] = ucfirst($row['estado']);
        $dataEstados[] = $row['cantidad'];
    }

    // 2. Consulta para Gráfica de Ocupación (Evolución Mensual - Año Actual)
    $anio_actual = date('Y');
    $sqlOcupacion = "SELECT MONTH(fecha_entrada) as mes, COUNT(*) as total 
                     FROM reservas 
                     WHERE YEAR(fecha_entrada) = :anio 
                     GROUP BY mes 
                     ORDER BY mes ASC";
    
    $stmt2 = $pdo->prepare($sqlOcupacion);
    $stmt2->execute([':anio' => $anio_actual]);
    
    // Inicialización de estructura para los 12 meses del año
    $nombresMeses = [1=>'Ene', 2=>'Feb', 3=>'Mar', 4=>'Abr', 5=>'May', 6=>'Jun', 
                     7=>'Jul', 8=>'Ago', 9=>'Sep', 10=>'Oct', 11=>'Nov', 12=>'Dic'];
    
    $labelsLine = [];
    $dataLine = [];
    $resultadosBD = [];

    // Mapeo de resultados de la base de datos
    while($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        $resultadosBD[$row['mes']] = $row['total'];
    }
    
    // Relleno de datos (incluyendo meses con 0 reservas)
    foreach ($nombresMeses as $numMes => $nombre) {
        $labelsLine[] = $nombre;
        $dataLine[] = isset($resultadosBD[$numMes]) ? $resultadosBD[$numMes] : 0;
    }

    // Retorno de respuesta en formato JSON
    header('Content-Type: application/json');
    echo json_encode([
        'estados' => [
            'labels' => $labelsEstados,
            'valores' => $dataEstados
        ],
        'ocupacion' => [
            'labels' => $labelsLine,
            'valores' => $dataLine
        ]
    ]);
    exit; 
}

// ---------------------------------------------------------
// 1. PROCESAMIENTO DE SOLICITUDES POST (Creación y Edición)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    if ($_POST['accion'] === 'guardar') {
        $id_reserva = isset($_POST['id_reserva']) ? $_POST['id_reserva'] : '';
        $id_cliente = $_POST['id_cliente'];
        $id_habitacion = $_POST['id_habitacion'];
        $id_usuario = $_POST['id_usuario']; 
        $fecha_entrada = $_POST['fecha_entrada'];
        $fecha_salida = $_POST['fecha_salida'];
        $total_habitacion = $_POST['total_habitacion'];
        $estado = $_POST['estado'];

        // Validación de consistencia de fechas
        if ($fecha_entrada > $fecha_salida) {
            header("Location: ../index.php?pagina=reservas&mensaje=error_fechas");
            exit;
        }

        try {
            // Inicio de transacción para asegurar consistencia entre Reserva y Habitación
            $pdo->beginTransaction(); 

            if (empty($id_reserva)) {
                // Caso: Inserción de nueva reserva
                $codigo = 'RES-' . strtoupper(substr(uniqid(), -5));
                $sql = "INSERT INTO reservas (codigo, id_cliente, id_habitacion, id_usuario, fecha_entrada, fecha_salida, total_habitacion, estado) 
                        VALUES (:codigo, :id_cliente, :id_habitacion, :id_usuario, :fecha_entrada, :fecha_salida, :total_habitacion, :estado)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':codigo' => $codigo, ':id_cliente' => $id_cliente, ':id_habitacion' => $id_habitacion,
                    ':id_usuario' => $id_usuario, ':fecha_entrada' => $fecha_entrada, ':fecha_salida' => $fecha_salida,
                    ':total_habitacion' => $total_habitacion, ':estado' => $estado
                ]);
            } else {
                // Caso: Actualización de reserva existente
                $sql = "UPDATE reservas SET id_cliente = :id_cliente, id_habitacion = :id_habitacion, 
                            fecha_entrada = :fecha_entrada, fecha_salida = :fecha_salida, 
                            total_habitacion = :total_habitacion, estado = :estado 
                        WHERE id_reserva = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':id_cliente' => $id_cliente, ':id_habitacion' => $id_habitacion,
                    ':fecha_entrada' => $fecha_entrada, ':fecha_salida' => $fecha_salida,
                    ':total_habitacion' => $total_habitacion, ':estado' => $estado, ':id' => $id_reserva
                ]);
            }

            // Sincronización automática del estado de la habitación
            // Se actualiza el estado de la habitación según el estado de la reserva
            $nuevo_estado_hab = '';
            if ($estado == 'confirmada') $nuevo_estado_hab = 'ocupada';
            elseif ($estado == 'finalizada') $nuevo_estado_hab = 'limpieza'; 
            elseif ($estado == 'cancelada') $nuevo_estado_hab = 'disponible';

            if ($nuevo_estado_hab != '') {
                $sqlHab = "UPDATE habitaciones SET estado = :nuevo_estado WHERE id_habitacion = :id_habitacion";
                $stmtHab = $pdo->prepare($sqlHab);
                $stmtHab->execute([':nuevo_estado' => $nuevo_estado_hab, ':id_habitacion' => $id_habitacion]);
            }

            // Confirmación de la transacción
            $pdo->commit(); 
            header("Location: ../index.php?pagina=reservas&mensaje=guardado");

        } catch (PDOException $e) {
            // Reversión de cambios en caso de error
            $pdo->rollBack(); 
            header("Location: ../index.php?pagina=reservas&mensaje=error_sistema");
        }
        exit;
    }
}

// ---------------------------------------------------------
// 2. PROCESAMIENTO DE SOLICITUDES GET (Eliminación)
// ---------------------------------------------------------
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
    
    // Verificación de Permisos (RBAC):
    // Solo los usuarios con rol de 'admin' pueden eliminar reservas.
    if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'admin') {
        header("Location: ../index.php?pagina=reservas&mensaje=acceso_denegado");
        exit;
    }

    $id_reserva = $_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM reservas WHERE id_reserva = :id");
        $stmt->execute([':id' => $id_reserva]);
        header("Location: ../index.php?pagina=reservas&mensaje=eliminado");
    } catch (PDOException $e) {
        header("Location: ../index.php?pagina=reservas&mensaje=error_sistema");
    }
    exit;
}

// Redirección predeterminada
header("Location: ../index.php?pagina=reservas");
exit;
?>