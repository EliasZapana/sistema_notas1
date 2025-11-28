<?php
require_once 'config.php';
verificarRol(['Administrador', 'Docente']);

$mensaje = '';
$tipo_mensaje = '';

// Obtener asignaturas según el rol
if ($_SESSION['rol'] == 'Administrador') {
    $asignaturas = $conn->query("SELECT * FROM asignaturas ORDER BY nombre")->fetchAll();
} else {
    $asignaturas = obtenerAsignaturasDocente($_SESSION['usuario_id']);
}

// Obtener estudiantes (inicialmente vacío, se llenará con AJAX)
$estudiantes = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion == 'crear') {
        $asignatura_id = $_POST['asignatura_id'];
        
        // Verificar permiso del docente sobre la asignatura
        if (!verificarPermisoAsignatura($asignatura_id) && $_SESSION['rol'] != 'Administrador') {
            $mensaje = "No tiene permiso para registrar notas en esta asignatura";
            $tipo_mensaje = "danger";
        } else {
            // Verificar que el estudiante pertenece al semestre de la asignatura
            $stmt = $conn->prepare("
                SELECT COUNT(*) 
                FROM estudiantes e 
                INNER JOIN asignaturas a ON e.semestre = a.semestre 
                WHERE e.id = ? AND a.id = ?
            ");
            $stmt->execute([$_POST['estudiante_id'], $asignatura_id]);
            $estudiante_valido = $stmt->fetchColumn();
            
            if (!$estudiante_valido) {
                $mensaje = "El estudiante seleccionado no pertenece al semestre de esta asignatura";
                $tipo_mensaje = "danger";
            } else {
                $conocimiento = $_POST['nota_conocimiento'];
                $evidencia = $_POST['nota_evidencia'];
                $producto = $_POST['nota_producto'];
                $asistencia = $_POST['asistencia'];
                
                // Validaciones
                if ($conocimiento < 0 || $conocimiento > 20 || $evidencia < 0 || $evidencia > 20 || $producto < 0 || $producto > 20) {
                    $mensaje = "Las notas deben estar entre 0 y 20";
                    $tipo_mensaje = "danger";
                } elseif ($asistencia < 0 || $asistencia > 100) {
                    $mensaje = "La asistencia debe estar entre 0 y 100";
                    $tipo_mensaje = "danger";
                } else {
                    try {
                        $stmt = $conn->prepare("INSERT INTO notas (estudiante_id, asignatura_id, periodo, nota_conocimiento, nota_evidencia, nota_producto, asistencia) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            $_POST['estudiante_id'],
                            $asignatura_id,
                            $_POST['periodo'],
                            $conocimiento,
                            $evidencia,
                            $producto,
                            $asistencia
                        ]);
                        $mensaje = "Nota registrada exitosamente";
                        $tipo_mensaje = "success";
                    } catch(PDOException $e) {
                        $mensaje = "Error: Ya existe una nota para este estudiante en esta asignatura y período";
                        $tipo_mensaje = "danger";
                    }
                }
            }
        }
    }
    
    if ($accion == 'editar') {
        $asignatura_id = $_POST['asignatura_id'];
        
        // Verificar permiso del docente sobre la asignatura
        if (!verificarPermisoAsignatura($asignatura_id) && $_SESSION['rol'] != 'Administrador') {
            $mensaje = "No tiene permiso para editar notas en esta asignatura";
            $tipo_mensaje = "danger";
        } else {
            $conocimiento = $_POST['nota_conocimiento'];
            $evidencia = $_POST['nota_evidencia'];
            $producto = $_POST['nota_producto'];
            $asistencia = $_POST['asistencia'];
            
            if ($conocimiento < 0 || $conocimiento > 20 || $evidencia < 0 || $evidencia > 20 || $producto < 0 || $producto > 20) {
                $mensaje = "Las notas deben estar entre 0 y 20";
                $tipo_mensaje = "danger";
            } elseif ($asistencia < 0 || $asistencia > 100) {
                $mensaje = "La asistencia debe estar entre 0 y 100";
                $tipo_mensaje = "danger";
            } else {
                try {
                    $stmt = $conn->prepare("UPDATE notas SET estudiante_id = ?, asignatura_id = ?, periodo = ?, nota_conocimiento = ?, nota_evidencia = ?, nota_producto = ?, asistencia = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['estudiante_id'],
                        $asignatura_id,
                        $_POST['periodo'],
                        $conocimiento,
                        $evidencia,
                        $producto,
                        $asistencia,
                        $_POST['id']
                    ]);
                    $mensaje = "Nota actualizada exitosamente";
                    $tipo_mensaje = "success";
                } catch(PDOException $e) {
                    $mensaje = "Error al actualizar";
                    $tipo_mensaje = "danger";
                }
            }
        }
    }
    
    if ($accion == 'eliminar') {
        // Obtener la asignatura de la nota a eliminar para verificar permisos
        $stmt = $conn->prepare("SELECT asignatura_id FROM notas WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $nota = $stmt->fetch();
        
        if (!verificarPermisoAsignatura($nota['asignatura_id']) && $_SESSION['rol'] != 'Administrador') {
            $mensaje = "No tiene permiso para eliminar esta nota";
            $tipo_mensaje = "danger";
        } else {
            try {
                $stmt = $conn->prepare("DELETE FROM notas WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $mensaje = "Nota eliminada exitosamente";
                $tipo_mensaje = "success";
            } catch(PDOException $e) {
                $mensaje = "Error al eliminar";
                $tipo_mensaje = "danger";
            }
        }
    }
}

// Obtener notas con información relacionada, filtrando por asignaturas del docente
if ($_SESSION['rol'] == 'Administrador') {
    $sql = "
        SELECT n.*, 
               e.nombre_completo as estudiante_nombre, 
               e.codigo as estudiante_codigo,
               a.nombre as asignatura_nombre,
               a.codigo as asignatura_codigo
        FROM notas n
        INNER JOIN estudiantes e ON n.estudiante_id = e.id
        INNER JOIN asignaturas a ON n.asignatura_id = a.id
        ORDER BY n.fecha_registro DESC
    ";
    $notas = $conn->query($sql)->fetchAll();
} else {
    $sql = "
        SELECT n.*, 
               e.nombre_completo as estudiante_nombre, 
               e.codigo as estudiante_codigo,
               a.nombre as asignatura_nombre,
               a.codigo as asignatura_codigo
        FROM notas n
        INNER JOIN estudiantes e ON n.estudiante_id = e.id
        INNER JOIN asignaturas a ON n.asignatura_id = a.id
        INNER JOIN docente_asignatura da ON a.id = da.asignatura_id
        WHERE da.docente_id = ?
        ORDER BY n.fecha_registro DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_SESSION['usuario_id']]);
    $notas = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Notas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #0d0de7ff 100%); }
        .card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-radius: 15px; }
        .badge-aprobado { background-color: #28a745; }
        .badge-desaprobado { background-color: #dc3545; }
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
        <h2 class="mb-4"><i class="bi bi-journal-text me-2"></i>Gestión de Notas</h2>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalNota" onclick="limpiarFormulario()">
            <i class="bi bi-plus-circle me-2"></i>Registrar Nota
        </button>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Estudiante</th>
                                <th>Unidad Didactica</th>
                                <th>Período</th>
                                <th>Conocimiento</th>
                                <th>Evidencia</th>
                                <th>Producto</th>
                                <th>Final</th>
                                <th>Asistencia</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($notas as $nota): ?>
                            <tr>
                                <td>
                                    <small class="text-muted"><?php echo $nota['estudiante_codigo']; ?></small><br>
                                    <?php echo htmlspecialchars($nota['estudiante_nombre']); ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo $nota['asignatura_codigo']; ?></small><br>
                                    <?php echo htmlspecialchars($nota['asignatura_nombre']); ?>
                                </td>
                                <td><?php echo $nota['periodo']; ?></td>
                                <td><?php echo number_format($nota['nota_conocimiento'], 2); ?></td>
                                <td><?php echo number_format($nota['nota_evidencia'], 2); ?></td>
                                <td><?php echo number_format($nota['nota_producto'], 2); ?></td>
                                <td><strong><?php echo number_format($nota['nota_final'], 2); ?></strong></td>
                                <td><?php echo $nota['asistencia']; ?>%</td>
                                <td>
                                    <?php if ($nota['nota_final'] >= 10.5): ?>
                                        <span class="badge badge-aprobado">Aprobado</span>
                                    <?php else: ?>
                                        <span class="badge badge-desaprobado">Desaprobado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='editarNota(<?php echo json_encode($nota); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?php echo $nota['id']; ?>)">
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
    <div class="modal fade" id="modalNota" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="formNota">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tituloModal">Registrar Nota</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="accion" id="accion" value="crear">
                        <input type="hidden" name="id" id="id">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Unidad didactica</label>
                                <select class="form-select" name="asignatura_id" id="asignatura_id" required onchange="cargarEstudiantes(this.value)">
                                    <option value="">Seleccione...</option>
                                    <?php foreach ($asignaturas as $asig): ?>
                                        <option value="<?php echo $asig['id']; ?>">
                                            <?php echo $asig['codigo'] . ' - ' . $asig['nombre']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Estudiante</label>
                                <select class="form-select" name="estudiante_id" id="estudiante_id" required disabled>
                                    <option value="">Primero seleccione una asignatura</option>
                                </select>
                                <div class="form-text" id="estudiante_help">Seleccione una asignatura para ver los estudiantes</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Período</label>
                            <input type="text" class="form-control" name="periodo" id="periodo" placeholder="Ej: 2025-1" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nota Conocimiento (0-20)</label>
                                <input type="number" class="form-control" name="nota_conocimiento" id="nota_conocimiento" min="0" max="20" step="0.01" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nota Evidencia (0-20)</label>
                                <input type="number" class="form-control" name="nota_evidencia" id="nota_evidencia" min="0" max="20" step="0.01" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nota Producto (0-20)</label>
                                <input type="number" class="form-control" name="nota_producto" id="nota_producto" min="0" max="20" step="0.01" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Asistencia (0-100%)</label>
                            <input type="number" class="form-control" name="asistencia" id="asistencia" min="0" max="100" required>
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
                        <p>¿Está seguro de eliminar esta nota?</p>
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
            document.getElementById('tituloModal').textContent = 'Registrar Nota';
            document.querySelector('#modalNota form').reset();
            document.getElementById('estudiante_id').disabled = true;
            document.getElementById('estudiante_id').innerHTML = '<option value="">Primero seleccione una asignatura</option>';
            document.getElementById('estudiante_help').textContent = 'Seleccione una asignatura para ver los estudiantes';
        }

        function cargarEstudiantes(asignaturaId) {
            const estudianteSelect = document.getElementById('estudiante_id');
            const helpText = document.getElementById('estudiante_help');
            
            if (!asignaturaId) {
                estudianteSelect.disabled = true;
                estudianteSelect.innerHTML = '<option value="">Primero seleccione una asignatura</option>';
                helpText.textContent = 'Seleccione una asignatura para ver los estudiantes';
                return;
            }
            
            // Mostrar loading
            estudianteSelect.disabled = true;
            estudianteSelect.innerHTML = '<option value="">Cargando estudiantes...</option>';
            helpText.textContent = 'Cargando lista de estudiantes...';
            
            // Hacer petición AJAX
            fetch('obtener_estudiantes.php?asignatura_id=' + asignaturaId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        estudianteSelect.innerHTML = '<option value="">Seleccione un estudiante</option>';
                        data.estudiantes.forEach(est => {
                            estudianteSelect.innerHTML += `<option value="${est.id}">${est.codigo} - ${est.nombre_completo}</option>`;
                        });
                        estudianteSelect.disabled = false;
                        helpText.textContent = `Se encontraron ${data.estudiantes.length} estudiantes para esta asignatura`;
                    } else {
                        estudianteSelect.innerHTML = '<option value="">Error al cargar estudiantes</option>';
                        helpText.textContent = 'Error: ' + data.message;
                    }
                })
                .catch(error => {
                    estudianteSelect.innerHTML = '<option value="">Error al cargar estudiantes</option>';
                    helpText.textContent = 'Error de conexión';
                    console.error('Error:', error);
                });
        }

        function editarNota(nota) {
            document.getElementById('accion').value = 'editar';
            document.getElementById('id').value = nota.id;
            document.getElementById('asignatura_id').value = nota.asignatura_id;
            document.getElementById('periodo').value = nota.periodo;
            document.getElementById('nota_conocimiento').value = nota.nota_conocimiento;
            document.getElementById('nota_evidencia').value = nota.nota_evidencia;
            document.getElementById('nota_producto').value = nota.nota_producto;
            document.getElementById('asistencia').value = nota.asistencia;
            document.getElementById('tituloModal').textContent = 'Editar Nota';
            
            // Cargar estudiantes para la asignatura seleccionada
            cargarEstudiantes(nota.asignatura_id);
            
            // Una vez cargados los estudiantes, seleccionar el correcto
            setTimeout(() => {
                document.getElementById('estudiante_id').value = nota.estudiante_id;
            }, 500);
            
            new bootstrap.Modal(document.getElementById('modalNota')).show();
        }

        function confirmarEliminar(id) {
            document.getElementById('id_eliminar').value = id;
            new bootstrap.Modal(document.getElementById('modalEliminar')).show();
        }
    </script>
</body>
</html>