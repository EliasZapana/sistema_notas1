<?php
require_once 'config.php';
verificarSesion();

header('Content-Type: application/json');

if (!isset($_GET['asignatura_id']) || empty($_GET['asignatura_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de asignatura no proporcionado']);
    exit;
}

$asignatura_id = $_GET['asignatura_id'];

// Verificar que el docente tiene permiso para esta asignatura
if ($_SESSION['rol'] == 'Docente' && !verificarPermisoAsignatura($asignatura_id)) {
    echo json_encode(['success' => false, 'message' => 'No tiene permiso para acceder a esta asignatura']);
    exit;
}

// Obtener estudiantes del mismo semestre que la asignatura
$stmt = $conn->prepare("
    SELECT e.* 
    FROM estudiantes e 
    INNER JOIN asignaturas a ON e.semestre = a.semestre 
    WHERE a.id = ?
    ORDER BY e.nombre_completo
");
$stmt->execute([$asignatura_id]);
$estudiantes = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'estudiantes' => $estudiantes
]);
?>