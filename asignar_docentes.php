<?php
require_once 'config.php';
verificarRol(['Administrador']);

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['asignar'])) {
        $docente_id = $_POST['docente_id'];
        $asignatura_id = $_POST['asignatura_id'];
        
        try {
            $stmt = $conn->prepare("INSERT INTO docente_asignatura (docente_id, asignatura_id) VALUES (?, ?)");
            $stmt->execute([$docente_id, $asignatura_id]);
            $mensaje = "Docente asignado a la asignatura exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error: Esta asignación ya existe";
            $tipo_mensaje = "danger";
        }
    }
    
    if (isset($_POST['eliminar_asignacion'])) {
        $asignacion_id = $_POST['asignacion_id'];
        
        try {
            $stmt = $conn->prepare("DELETE FROM docente_asignatura WHERE id = ?");
            $stmt->execute([$asignacion_id]);
            $mensaje = "Asignación eliminada exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error al eliminar la asignación";
            $tipo_mensaje = "danger";
        }
    }
}

// Obtener docentes, asignaturas y asignaciones actuales
$docentes = $conn->query("SELECT * FROM usuarios WHERE rol = 'Docente' ORDER BY nombre_completo")->fetchAll();
$asignaturas = $conn->query("SELECT * FROM asignaturas ORDER BY nombre")->fetchAll();

$asignaciones = $conn->query("
    SELECT da.*, u.nombre_completo as docente_nombre, a.nombre as asignatura_nombre, a.codigo as asignatura_codigo
    FROM docente_asignatura da
    INNER JOIN usuarios u ON da.docente_id = u.id
    INNER JOIN asignaturas a ON da.asignatura_id = a.id
    ORDER BY u.nombre_completo, a.nombre
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignar Docentes a Asignaturas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #0f12f1ff 100%); }
        .card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-radius: 15px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><i class="bi bi-mortarboard-fill me-2"></i>Sistema de Notas</a>
            <a href="dashboard.php" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
        </div>
    </nav>

    <div class="container py-4">
        <h2 class="mb-4"><i class="bi bi-person-check me-2"></i>Asignar Docentes a Asignaturas</h2>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Nueva Asignación</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Docente</label>
                                <select class="form-select" name="docente_id" required>
                                    <option value="">Seleccione un docente...</option>
                                    <?php foreach ($docentes as $doc): ?>
                                        <option value="<?php echo $doc['id']; ?>"><?php echo $doc['nombre_completo']; ?> (<?php echo $doc['usuario']; ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Asignatura</label>
                                <select class="form-select" name="asignatura_id" required>
                                    <option value="">Seleccione una asignatura...</option>
                                    <?php foreach ($asignaturas as $asig): ?>
                                        <option value="<?php echo $asig['id']; ?>"><?php echo $asig['codigo'] . ' - ' . $asig['nombre']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="asignar" class="btn btn-primary">Asignar</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Asignaciones Actuales</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($asignaciones) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Docente</th>
                                            <th>Asignatura</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($asignaciones as $asig): ?>
                                        <tr>
                                            <td><?php echo $asig['docente_nombre']; ?></td>
                                            <td><?php echo $asig['asignatura_codigo'] . ' - ' . $asig['asignatura_nombre']; ?></td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="asignacion_id" value="<?php echo $asig['id']; ?>">
                                                    <button type="submit" name="eliminar_asignacion" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar esta asignación?')">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No hay asignaciones registradas.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>