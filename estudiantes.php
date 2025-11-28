<?php
require_once 'config.php';
verificarRol(['Administrador', 'Docente']);

$mensaje = '';
$tipo_mensaje = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion == 'crear') {
        $codigo = $_POST['codigo'];
        $nombre = $_POST['nombre_completo'];
        $semestre = $_POST['semestre'];
        $email = $_POST['email'];
        
        try {
            $stmt = $conn->prepare("INSERT INTO estudiantes (codigo, nombre_completo, semestre, email) VALUES (?, ?, ?, ?)");
            $stmt->execute([$codigo, $nombre, $semestre, $email]);
            $mensaje = "Estudiante registrado exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
    
    if ($accion == 'editar') {
        $id = $_POST['id'];
        $codigo = $_POST['codigo'];
        $nombre = $_POST['nombre_completo'];
        $semestre = $_POST['semestre'];
        $email = $_POST['email'];
        
        try {
            $stmt = $conn->prepare("UPDATE estudiantes SET codigo = ?, nombre_completo = ?, semestre = ?, email = ? WHERE id = ?");
            $stmt->execute([$codigo, $nombre, $semestre, $email, $id]);
            $mensaje = "Estudiante actualizado exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
    
    if ($accion == 'eliminar') {
        $id = $_POST['id'];
        try {
            $stmt = $conn->prepare("DELETE FROM estudiantes WHERE id = ?");
            $stmt->execute([$id]);
            $mensaje = "Estudiante eliminado exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error al eliminar";
            $tipo_mensaje = "danger";
        }
    }
}

// Obtener lista de estudiantes
$stmt = $conn->query("SELECT * FROM estudiantes ORDER BY nombre_completo");
$estudiantes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Estudiantes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #2e15f1ff 100%); }
        .card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-radius: 15px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-mortarboard-fill me-2"></i>Sistema de Notas
            </a>
            <a href="dashboard.php" class="btn btn-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Volver
            </a>
        </div>
    </nav>

    <div class="container py-4">
        <h2 class="mb-4"><i class="bi bi-people-fill me-2"></i>Gestión de Estudiantes</h2>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Botón para agregar -->
        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalEstudiante" onclick="limpiarFormulario()">
            <i class="bi bi-plus-circle me-2"></i>Nuevo Estudiante
        </button>

        <!-- Tabla de estudiantes -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Nombre Completo</th>
                                <th>Semestre</th>
                                <th>Email</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estudiantes as $est): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($est['codigo']); ?></td>
                                <td><?php echo htmlspecialchars($est['nombre_completo']); ?></td>
                                <td><?php echo $est['semestre']; ?></td>
                                <td><?php echo htmlspecialchars($est['email']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='editarEstudiante(<?php echo json_encode($est); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?php echo $est['id']; ?>)">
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

    <!-- Modal para crear/editar -->
    <div class="modal fade" id="modalEstudiante" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="formEstudiante">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tituloModal">Nuevo Estudiante</h5>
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
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" name="nombre_completo" id="nombre_completo" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Semestre</label>
                            <input type="number" class="form-control" name="semestre" id="semestre" min="1" max="12" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="email" required>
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

    <!-- Modal confirmar eliminación -->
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
                        <p>¿Está seguro de eliminar este estudiante? Esta acción no se puede deshacer.</p>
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
            document.getElementById('formEstudiante').reset();
            document.getElementById('accion').value = 'crear';
            document.getElementById('tituloModal').textContent = 'Nuevo Estudiante';
        }

        function editarEstudiante(est) {
            document.getElementById('accion').value = 'editar';
            document.getElementById('id').value = est.id;
            document.getElementById('codigo').value = est.codigo;
            document.getElementById('nombre_completo').value = est.nombre_completo;
            document.getElementById('semestre').value = est.semestre;
            document.getElementById('email').value = est.email;
            document.getElementById('tituloModal').textContent = 'Editar Estudiante';
            new bootstrap.Modal(document.getElementById('modalEstudiante')).show();
        }

        function confirmarEliminar(id) {
            document.getElementById('id_eliminar').value = id;
            new bootstrap.Modal(document.getElementById('modalEliminar')).show();
        }
    </script>
</body>
</html>