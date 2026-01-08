<?php
/**
 * HabitacionControlador.php
 * Controlador encargado de la gestión de habitaciones (CRUD).
 * Incluye la lógica para el procesamiento, almacenamiento y eliminación de imágenes asociadas.
 */

session_start();
require_once '../config/conexion.php';

// Verificación de sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php?pagina=login");
    exit;
}

// =======================================================
// 1. PROCESAMIENTO DE SOLICITUDES POST (Creación y Edición)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    if ($_POST['accion'] === 'guardar') {
        // Obtención de datos del formulario
        $id_habitacion = isset($_POST['id_habitacion']) ? $_POST['id_habitacion'] : '';
        $numero        = trim($_POST['numero']);
        $piso          = $_POST['piso'];
        $id_categoria  = $_POST['id_categoria'];
        $estado        = $_POST['estado'];
        
        // --- PROCESAMIENTO DE ARCHIVOS DE IMAGEN ---
        $nombre_imagen = null; 
        $ruta_carpeta  = "../recursos/img/habitaciones/";

        // Verificación de carga de archivo
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $nombre_temporal = $_FILES['imagen']['tmp_name'];
            $nombre_original = $_FILES['imagen']['name'];
            $extension       = pathinfo($nombre_original, PATHINFO_EXTENSION);
            
            // Validación de extensiones permitidas
            $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array(strtolower($extension), $permitidos)) {
                // Generación de nombre único para evitar colisiones: hab_NUMERO_HASH.ext
                $nuevo_nombre = "hab_" . $numero . "_" . uniqid() . "." . $extension;
                $ruta_destino = $ruta_carpeta . $nuevo_nombre;
                
                if (move_uploaded_file($nombre_temporal, $ruta_destino)) {
                    $nombre_imagen = $nuevo_nombre;
                }
            }
        }

        try {
            if (empty($id_habitacion)) {
                // --- CASO 1: INSERTAR NUEVO REGISTRO ---
                
                // Asignación de imagen predeterminada si no se carga ninguna
                if (!$nombre_imagen) {
                    $nombre_imagen = 'default.jpg';
                }

                $sql = "INSERT INTO habitaciones (numero, piso, id_categoria, estado, imagen) 
                        VALUES (:numero, :piso, :id_categoria, :estado, :imagen)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':numero'       => $numero,
                    ':piso'         => $piso,
                    ':id_categoria' => $id_categoria,
                    ':estado'       => $estado,
                    ':imagen'       => $nombre_imagen
                ]);

            } else {
                // --- CASO 2: ACTUALIZAR REGISTRO EXISTENTE ---
                
                if ($nombre_imagen) {
                    // Gestión de almacenamiento: Eliminar imagen anterior del servidor si se reemplaza
                    $stmt_img = $pdo->prepare("SELECT imagen FROM habitaciones WHERE id_habitacion = :id");
                    $stmt_img->execute([':id' => $id_habitacion]);
                    $img_actual = $stmt_img->fetchColumn();

                    // Eliminación física del archivo anterior (si existe y no es la imagen por defecto)
                    if ($img_actual && $img_actual != 'default.jpg' && file_exists($ruta_carpeta . $img_actual)) {
                        unlink($ruta_carpeta . $img_actual);
                    }

                    // Actualización de registro incluyendo la nueva imagen
                    $sql = "UPDATE habitaciones SET numero = :numero, piso = :piso, 
                            id_categoria = :id_categoria, estado = :estado, imagen = :imagen 
                            WHERE id_habitacion = :id";
                    $params = [
                        ':numero' => $numero, ':piso' => $piso, ':id_categoria' => $id_categoria,
                        ':estado' => $estado, ':imagen' => $nombre_imagen, ':id' => $id_habitacion
                    ];
                } else {
                    // Actualización de datos sin modificar la imagen existente
                    $sql = "UPDATE habitaciones SET numero = :numero, piso = :piso, 
                            id_categoria = :id_categoria, estado = :estado 
                            WHERE id_habitacion = :id";
                    $params = [
                        ':numero' => $numero, ':piso' => $piso, ':id_categoria' => $id_categoria,
                        ':estado' => $estado, ':id' => $id_habitacion
                    ];
                }
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }

            header("Location: ../index.php?pagina=habitaciones&mensaje=guardado");

        } catch (PDOException $e) {
            // Manejo de error por duplicidad (ej. Número de habitación ya existente)
            header("Location: ../index.php?pagina=habitaciones&mensaje=error");
        }
        exit;
    }
}

// =======================================================
// 2. PROCESAMIENTO DE SOLICITUDES GET (Eliminación)
// =======================================================
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        // Recuperación del nombre de la imagen antes de eliminar el registro
        $stmt_img = $pdo->prepare("SELECT imagen FROM habitaciones WHERE id_habitacion = :id");
        $stmt_img->execute([':id' => $id]);
        $imagen = $stmt_img->fetchColumn();

        // Eliminación del registro en la base de datos
        $stmt = $pdo->prepare("DELETE FROM habitaciones WHERE id_habitacion = :id");
        $stmt->execute([':id' => $id]);

        // Eliminación del archivo físico asociado para liberar espacio
        if ($imagen && $imagen != 'default.jpg') {
            $ruta_archivo = "../recursos/img/habitaciones/" . $imagen;
            if (file_exists($ruta_archivo)) {
                unlink($ruta_archivo);
            }
        }

        header("Location: ../index.php?pagina=habitaciones&mensaje=eliminado");
    } catch (PDOException $e) {
        // Manejo de restricción de clave foránea (FK Restrict)
        // Impide eliminar habitaciones que tienen reservas asociadas
        header("Location: ../index.php?pagina=habitaciones&mensaje=error_fk"); 
    }
    exit;
}

// Redirección predeterminada
header("Location: ../index.php?pagina=habitaciones");
?>