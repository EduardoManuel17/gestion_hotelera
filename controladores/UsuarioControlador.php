<?php
/**
 * UsuarioControlador.php
 * Controlador para la administración de usuarios del sistema.
 * Implementa control de acceso basado en roles (RBAC) y gestión de seguridad.
 */

session_start();
require_once '../config/conexion.php';

// =======================================================
// VERIFICACIÓN DE PERMISOS (RBAC)
// =======================================================
// Restricción de acceso: Solo usuarios con rol 'admin' pueden acceder a este controlador.
// Se valida la existencia de la sesión y el rol específico.
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'admin') {
    // Redirección al dashboard con mensaje de denegación si no cumple los requisitos
    header("Location: ../index.php?pagina=dashboard&mensaje=acceso_denegado");
    exit;
}

// =======================================================
// 1. PROCESAMIENTO DE SOLICITUDES POST (Creación y Edición)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    if ($_POST['accion'] === 'guardar') {
        $id_usuario = $_POST['id_usuario'];
        $nombre     = trim($_POST['nombre']);
        $apellido   = trim($_POST['apellido']);
        $email      = trim($_POST['email']);
        $password   = $_POST['password'];
        $rol        = $_POST['rol'];
        $estado     = $_POST['estado'];

        // Validación de campos obligatorios
        if (empty($nombre) || empty($email)) {
            header("Location: ../index.php?pagina=usuarios&mensaje=error_vacio");
            exit;
        }

        try {
            if (empty($id_usuario)) {
                // --- CASO: CREACIÓN DE NUEVO USUARIO ---
                
                if(empty($password)) {
                     header("Location: ../index.php?pagina=usuarios&mensaje=error_vacio");
                     exit;
                }
                
                // Generación de hash seguro para la contraseña
                $pass_hash = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO usuarios (nombre, apellido, email, password, rol, estado) 
                        VALUES (:nombre, :apellido, :email, :pass, :rol, :estado)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre'   => $nombre, 
                    ':apellido' => $apellido, 
                    ':email'    => $email,
                    ':pass'     => $pass_hash, 
                    ':rol'      => $rol, 
                    ':estado'   => $estado
                ]);
                header("Location: ../index.php?pagina=usuarios&mensaje=creado");

            } else {
                // --- CASO: EDICIÓN DE USUARIO EXISTENTE ---
                
                // Si no se proporciona una nueva contraseña, se mantienen los datos existentes
                if (empty($password)) {
                    $sql = "UPDATE usuarios SET nombre=:nombre, apellido=:apellido, email=:email, rol=:rol, estado=:estado WHERE id_usuario=:id";
                    $params = [
                        ':nombre' => $nombre, ':apellido' => $apellido, ':email' => $email,
                        ':rol' => $rol, ':estado' => $estado, ':id' => $id_usuario
                    ];
                } else {
                    // Si se proporciona contraseña, se genera el nuevo hash y se actualiza
                    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios SET nombre=:nombre, apellido=:apellido, email=:email, password=:pass, rol=:rol, estado=:estado WHERE id_usuario=:id";
                    $params = [
                        ':nombre' => $nombre, ':apellido' => $apellido, ':email' => $email,
                        ':pass' => $pass_hash, ':rol' => $rol, ':estado' => $estado, ':id' => $id_usuario
                    ];
                }
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                
                header("Location: ../index.php?pagina=usuarios&mensaje=editado");
            }

        } catch (PDOException $e) {
            header("Location: ../index.php?pagina=usuarios&mensaje=error_duplicado");
        }
        exit;
    }
}

// =======================================================
// 2. PROCESAMIENTO DE SOLICITUDES GET (Eliminación)
// =======================================================
if (isset($_GET['accion']) && $_GET['accion'] === 'eliminar') {
    $id = $_GET['id'];
    
    // Medida de seguridad: Impedir que el administrador elimine su propia cuenta activa
    if($id == $_SESSION['usuario_id']){
        header("Location: ../index.php?pagina=usuarios&mensaje=error_sistema");
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$id]);
        header("Location: ../index.php?pagina=usuarios&mensaje=eliminado");
    } catch (Exception $e) {
        // Manejo de errores de integridad referencial (ej. usuario con historial de acciones)
        header("Location: ../index.php?pagina=usuarios&mensaje=error_historial");
    }
    exit;
}
?>