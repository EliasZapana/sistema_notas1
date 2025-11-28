<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistema_notas1');
define('DB_USER', 'root');
define('DB_PASS', '');

// Crear conexión
try {
    $conn = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Iniciar sesión
session_start();

// Función para verificar autenticación
function verificarSesion() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: index.php");
        exit();
    }
}

// Función para verificar rol
function verificarRol($roles_permitidos) {
    verificarSesion();
    if (!in_array($_SESSION['rol'], $roles_permitidos)) {
        header("Location: dashboard.php");
        exit();
    }
}

// Función para verificar si un docente tiene permiso sobre una asignatura
function verificarPermisoAsignatura($asignatura_id) {
    global $conn;
    
    if ($_SESSION['rol'] == 'Administrador') {
        return true; // Los administradores tienen acceso a todo
    }
    
    if ($_SESSION['rol'] == 'Docente') {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM docente_asignatura WHERE docente_id = ? AND asignatura_id = ?");
        $stmt->execute([$_SESSION['usuario_id'], $asignatura_id]);
        return $stmt->fetchColumn() > 0;
    }
    
    return false;
}

// Función para obtener las asignaturas de un docente
function obtenerAsignaturasDocente($docente_id) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT a.* 
        FROM asignaturas a 
        INNER JOIN docente_asignatura da ON a.id = da.asignatura_id 
        WHERE da.docente_id = ?
        ORDER BY a.nombre
    ");
    $stmt->execute([$docente_id]);
    return $stmt->fetchAll();
}


// Función para obtener estudiantes por semestre de asignatura
function obtenerEstudiantesPorAsignatura($asignatura_id) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT e.* 
        FROM estudiantes e 
        INNER JOIN asignaturas a ON e.semestre = a.semestre 
        WHERE a.id = ?
        ORDER BY e.nombre_completo
    ");
    $stmt->execute([$asignatura_id]);
    return $stmt->fetchAll();
}

?>