<?php
require_once 'config.php';
verificarRol(['Administrador', 'Docente']);

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion == 'crear') {
        try {
            $stmt = $conn->prepare("INSERT INTO asignaturas (codigo, nombre, semestre, creditos) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_POST['codigo'], $_POST['nombre'], $_POST['semestre'], $_POST['creditos']]);
            $mensaje = "Asignatura creada exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
    
    if ($accion == 'editar') {
        try {
            $stmt = $conn->prepare("UPDATE asignaturas SET codigo = ?, nombre = ?, semestre = ?, creditos = ? WHERE id = ?");
            $stmt->execute([$_POST['codigo'], $_POST['nombre'], $_POST['semestre'], $_POST['creditos'], $_POST['id']]);
            $mensaje = "Asignatura actualizada exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
    
    if ($accion == 'eliminar') {
        try {
            $stmt = $conn->prepare("DELETE FROM asignaturas WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Asignatura eliminada exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error al eliminar";
            $tipo_mensaje = "danger";
        }
    }
}

$stmt = $conn->query("SELECT * FROM asignaturas ORDER BY semestre, nombre");
$asignaturas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Asignaturas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #250fefff 100%); }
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
        <h2 class="mb-4"><i class="bi bi-book-fill me-2"></i>Gestión de Asignaturas</h2>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalAsignatura" onclick="limpiarFormulario()">
            <i class="bi bi-plus-circle me-2"></i>Nueva Asignatura
        </button>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Unidad Didactica</th>
                                <th>Semestre</th>
                                <th>Créditos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($asignaturas as $asig): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($asig['codigo']); ?></td>
                                <td><?php echo htmlspecialchars($asig['nombre']); ?></td>
                                <td><?php echo $asig['semestre']; ?></td>
                                <td><?php echo $asig['creditos']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='editarAsignatura(<?php echo json_encode($asig); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?php echo $asig['id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal crear/editar -->
    <div class="modal fade" id="modalAsignatura" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tituloModal">Nueva Unidad Didactica</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="accion" id="accion" value="crear">
                        <input type="hidden" name="id" id="id">
                        <div class="mb-3">
                            <label class="form-label">Código</label>
                            <input type="text" class="form-control" name="codigo" id="codigo" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Unidad Didactica</label>
                            <input type="text" class="form-control" name="nombre" id="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Semestre</label>
                            <input type="number" class="form-control" name="semestre" id="semestre" min="1" max="12" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Créditos</label>
                            <input type="number" class="form-control" name="creditos" id="creditos" min="1" max="6" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal eliminar -->
    <div class="modal fade" id="modalEliminar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Confirmar Eliminación</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id" id="id_eliminar">
                        <p>¿Está seguro de eliminar esta Unidad Didactica?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function limpiarFormulario() {
            document.getElementById('accion').value = 'crear';
            document.getElementById('tituloModal').textContent = 'Nueva Asignatura';
            document.querySelector('#modalAsignatura form').reset();
        }

        function editarAsignatura(asig) {
            document.getElementById('accion').value = 'editar';
            document.getElementById('id').value = asig.id;
            document.getElementById('codigo').value = asig.codigo;
            document.getElementById('nombre').value = asig.nombre;
            document.getElementById('semestre').value = asig.semestre;
            document.getElementById('creditos').value = asig.creditos;
            document.getElementById('tituloModal').textContent = 'Editar Asignatura';
            new bootstrap.Modal(document.getElementById('modalAsignatura')).show();
        }

        function confirmarEliminar(id) {
            document.getElementById('id_eliminar').value = id;
            new bootstrap.Modal(document.getElementById('modalEliminar')).show();
        }
    </script>
</body>
</html>