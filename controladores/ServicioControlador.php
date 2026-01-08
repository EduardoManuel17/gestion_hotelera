<?php
/**
 * ServicioControlador.php
 * Controlador encargado de la gestión del catálogo de servicios y productos.
 * Incluye la lógica CRUD y la manipulación de archivos de imagen asociados.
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
        $id     = isset($_POST['id_servicio']) ? $_POST['id_servicio'] : '';
        $nombre = trim($_POST['nombre']);
        $tipo   = $_POST['tipo'];   // Tipos: 'servicio' o 'producto'
        $precio = $_POST['precio'];

        // Validación de campos obligatorios
        if (empty($nombre) || empty($precio)) {
            header("Location: ../index.php?pagina=servicios&mensaje=error_vacio");
            exit;
        }

        // --- GESTIÓN DE CARGA DE IMÁGENES ---
        $nombre_imagen = null; 
        $ruta_carpeta  = "../recursos/img/servicios/";

        // Verificación y creación del directorio de destino si no existe
        if (!file_exists($ruta_carpeta)) {
            mkdir($ruta_carpeta, 0777, true);
        }

        // Procesamiento del archivo subido
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $nombre_tmp = $_FILES['imagen']['tmp_name'];
            $nombre_orig = $_FILES['imagen']['name'];
            $extension = pathinfo($nombre_orig, PATHINFO_EXTENSION);
            
            // Validación de extensiones permitidas
            $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array(strtolower($extension), $permitidos)) {
                // Generación de nombre único para el archivo almacenado
                $nuevo_nombre = "serv_" . uniqid() . "." . $extension;
                $ruta_destino = $ruta_carpeta . $nuevo_nombre;
                
                if (move_uploaded_file($nombre_tmp, $ruta_destino)) {
                    $nombre_imagen = $nuevo_nombre;
                }
            }
        }

        try {
            if (empty($id)) {
                // --- CASO: INSERCIÓN DE NUEVO REGISTRO ---
                // Inserción en base de datos (imagen puede ser NULL)
                $sql = "INSERT INTO servicios (nombre, tipo, precio, imagen) VALUES (:nombre, :tipo, :precio, :imagen)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre, 
                    ':tipo' => $tipo, 
                    ':precio' => $precio,
                    ':imagen' => $nombre_imagen
                ]);
                
                header("Location: ../index.php?pagina=servicios&mensaje=creado");

            } else {
                // --- CASO: ACTUALIZACIÓN DE REGISTRO EXISTENTE ---
                if ($nombre_imagen) {
                    // 1. Recuperación y eliminación de la imagen anterior del servidor
                    $stmtImg = $pdo->prepare("SELECT imagen FROM servicios WHERE id_servicio = :id");
                    $stmtImg->execute([':id' => $id]);
                    $img_actual = $stmtImg->fetchColumn();

                    if ($img_actual && file_exists($ruta_carpeta . $img_actual)) {
                        unlink($ruta_carpeta . $img_actual);
                    }

                    // 2. Actualización del registro con la nueva imagen
                    $sql = "UPDATE servicios SET nombre=:nombre, tipo=:tipo, precio=:precio, imagen=:imagen WHERE id_servicio=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':nombre' => $nombre, 
                        ':tipo' => $tipo, 
                        ':precio' => $precio, 
                        ':imagen' => $nombre_imagen,
                        ':id' => $id
                    ]);

                } else {
                    // 2. Actualización de datos manteniendo la imagen actual
                    $sql = "UPDATE servicios SET nombre=:nombre, tipo=:tipo, precio=:precio WHERE id_servicio=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':nombre' => $nombre, 
                        ':tipo' => $tipo, 
                        ':precio' => $precio, 
                        ':id' => $id
                    ]);
                }
                
                header("Location: ../index.php?pagina=servicios&mensaje=editado");
            }
        } catch (PDOException $e) {
            header("Location: ../index.php?pagina=servicios&mensaje=error_sistema");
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
        // 1. Recuperación del nombre de archivo para limpieza del servidor
        $stmtImg = $pdo->prepare("SELECT imagen FROM servicios WHERE id_servicio = :id");
        $stmtImg->execute([':id' => $id]);
        $imagen = $stmtImg->fetchColumn();

        // 2. Eliminación del registro en la base de datos
        $stmt = $pdo->prepare("DELETE FROM servicios WHERE id_servicio = :id");
        $stmt->execute([':id' => $id]);

        // 3. Eliminación física del archivo de imagen si existe
        if ($imagen && file_exists("../recursos/img/servicios/" . $imagen)) {
            unlink("../recursos/img/servicios/" . $imagen);
        }

        header("Location: ../index.php?pagina=servicios&mensaje=eliminado");

    } catch (PDOException $e) {
        // Manejo de error de integridad referencial (el servicio tiene historial de consumo)
        header("Location: ../index.php?pagina=servicios&mensaje=error_historial");
    }
    exit;
}

// Redirección predeterminada
header("Location: ../index.php?pagina=servicios");
?>