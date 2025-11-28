<?php
require_once 'config.php';
verificarSesion();

// Determinar el estudiante según el rol
$estudiante_id = null;
if ($_SESSION['rol'] == 'Estudiante') {
    $stmt = $conn->prepare("SELECT id FROM estudiantes WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $est = $stmt->fetch();
    $estudiante_id = $est['id'] ?? null;
}

// Obtener asignaturas según el rol
if ($_SESSION['rol'] == 'Administrador') {
    $asignaturas = $conn->query("SELECT * FROM asignaturas ORDER BY nombre")->fetchAll();
} elseif ($_SESSION['rol'] == 'Docente') {
    $asignaturas = obtenerAsignaturasDocente($_SESSION['usuario_id']);
} else {
    $asignaturas = [];
}

// Procesar filtros
if ($_SESSION['rol'] == 'Estudiante') {
    $filtro_estudiante = $estudiante_id;
    $filtro_asignatura = $_POST['asignatura_id'] ?? '';
    $filtro_periodo = $_POST['periodo'] ?? '';
} else {
    $filtro_estudiante = $_POST['estudiante_id'] ?? '';
    $filtro_asignatura = $_POST['asignatura_id'] ?? '';
    $filtro_periodo = $_POST['periodo'] ?? '';
}

// Si es docente y selecciona una asignatura, obtener estudiantes de esa asignatura
$estudiantes_asignatura = [];
if ($_SESSION['rol'] == 'Docente' && $filtro_asignatura) {
    $estudiantes_asignatura = obtenerEstudiantesPorAsignatura($filtro_asignatura);
}

// Construir consulta
$sql = "
    SELECT n.*, 
           e.nombre_completo as estudiante_nombre, 
           e.codigo as estudiante_codigo,
           a.nombre as asignatura_nombre,
           a.codigo as asignatura_codigo,
           a.creditos
    FROM notas n
    INNER JOIN estudiantes e ON n.estudiante_id = e.id
    INNER JOIN asignaturas a ON n.asignatura_id = a.id
    WHERE 1=1
";

$params = [];
if ($filtro_estudiante) {
    $sql .= " AND n.estudiante_id = ?";
    $params[] = $filtro_estudiante;
}
if ($filtro_asignatura) {
    $sql .= " AND n.asignatura_id = ?";
    $params[] = $filtro_asignatura;
}
if ($filtro_periodo) {
    $sql .= " AND n.periodo = ?";
    $params[] = $filtro_periodo;
}

// Si es docente, filtrar por sus asignaturas
if ($_SESSION['rol'] == 'Docente') {
    if (empty($filtro_asignatura)) {
        // Si no hay filtro de asignatura, mostrar todas las asignaturas del docente
        $docente_asignaturas = obtenerAsignaturasDocente($_SESSION['usuario_id']);
        $asignatura_ids = array_column($docente_asignaturas, 'id');
        if (!empty($asignatura_ids)) {
            $placeholders = str_repeat('?,', count($asignatura_ids) - 1) . '?';
            $sql .= " AND n.asignatura_id IN ($placeholders)";
            $params = array_merge($params, $asignatura_ids);
        }
    } else {
        // Verificar que el docente tiene permiso para la asignatura seleccionada
        if (!verificarPermisoAsignatura($filtro_asignatura)) {
            $sql .= " AND 1=0"; // No mostrar resultados
        }
    }
}

// Si es estudiante, asegurarse de que solo vea sus notas
if ($_SESSION['rol'] == 'Estudiante' && $estudiante_id) {
    $sql .= " AND n.estudiante_id = ?";
    $params[] = $estudiante_id;
}

$sql .= " ORDER BY e.nombre_completo, n.periodo DESC, a.nombre";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$notas = $stmt->fetchAll();

// Obtener listas para filtros
$estudiantes = [];
$periodos = [];

if ($_SESSION['rol'] != 'Estudiante') {
    if ($_SESSION['rol'] == 'Docente' && $filtro_asignatura) {
        // Para docentes, mostrar solo estudiantes de la asignatura seleccionada
        $estudiantes = $estudiantes_asignatura;
    } else {
        $estudiantes = $conn->query("SELECT * FROM estudiantes ORDER BY nombre_completo")->fetchAll();
    }
} else {
    // Para estudiantes, obtener solo sus datos
    if ($estudiante_id) {
        $stmt = $conn->prepare("SELECT * FROM estudiantes WHERE id = ?");
        $stmt->execute([$estudiante_id]);
        $estudiantes = $stmt->fetchAll();
    }
}

// Obtener periodos según el rol
if ($_SESSION['rol'] == 'Estudiante' && $estudiante_id) {
    $stmt = $conn->prepare("SELECT DISTINCT periodo FROM notas WHERE estudiante_id = ? ORDER BY periodo DESC");
    $stmt->execute([$estudiante_id]);
    $periodos = $stmt->fetchAll();
} else {
    $periodos = $conn->query("SELECT DISTINCT periodo FROM notas ORDER BY periodo DESC")->fetchAll();
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #0b0beaff 100%); }
        .card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-radius: 15px; }
        .badge-aprobado { background-color: #28a745; }
        .badge-desaprobado { background-color: #dc3545; }
        @media print {
            .no-print { display: none; }
            body { background: white; }
            .card { box-shadow: none; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark no-print">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><i class="bi bi-mortarboard-fill me-2"></i>Sistema de Notas</a>
            <a href="dashboard.php" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
        </div>
    </nav>

    <div class="container py-4">
        <h2 class="mb-4"><i class="bi bi-file-earmark-bar-graph me-2"></i>Reportes de Notas</h2>
        
        <!-- Filtros -->
        <div class="card mb-4 no-print">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Filtros</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <?php if ($_SESSION['rol'] != 'Estudiante'): ?>
                        <div class="col-md-4">
                            <label class="form-label">Estudiante</label>
                            <select class="form-select" name="estudiante_id">
                                <option value="">Todos los estudiantes</option>
                                <?php foreach ($estudiantes as $est): ?>
                                    <option value="<?php echo $est['id']; ?>" <?php echo $filtro_estudiante == $est['id'] ? 'selected' : ''; ?>>
                                        <?php echo $est['codigo'] . ' - ' . $est['nombre_completo']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php else: ?>
                        <div class="col-md-4">
                            <label class="form-label">Estudiante</label>
                            <select class="form-select" name="estudiante_id" disabled>
                                <?php foreach ($estudiantes as $est): ?>
                                    <option value="<?php echo $est['id']; ?>" selected>
                                        <?php echo $est['codigo'] . ' - ' . $est['nombre_completo']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Solo puedes ver tus propias notas</small>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-md-4">
                            <label class="form-label">Asignatura</label>
                            <select class="form-select" name="asignatura_id">
                                <option value="">Todas las asignaturas</option>
                                <?php foreach ($asignaturas as $asig): ?>
                                    <option value="<?php echo $asig['id']; ?>" <?php echo $filtro_asignatura == $asig['id'] ? 'selected' : ''; ?>>
                                        <?php echo $asig['codigo'] . ' - ' . $asig['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Período</label>
                            <select class="form-select" name="periodo">
                                <option value="">Todos los períodos</option>
                                <?php foreach ($periodos as $per): ?>
                                    <option value="<?php echo $per['periodo']; ?>" <?php echo $filtro_periodo == $per['periodo'] ? 'selected' : ''; ?>>
                                        <?php echo $per['periodo']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search me-2"></i>Buscar
                        </button>
                        <a href="reportes.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-clockwise me-2"></i>Limpiar Filtros
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Botones de exportación -->
        <?php if (count($notas) > 0): ?>
        <div class="mb-3 no-print">
            <button onclick="window.print()" class="btn btn-danger">
                <i class="bi bi-file-pdf me-2"></i>Imprimir/PDF
            </button>
            <button onclick="exportarExcel()" class="btn btn-success">
                <i class="bi bi-file-excel me-2"></i>Exportar Excel
            </button>
        </div>
        <?php endif; ?>

        <!-- Resultados -->
        <?php if (count($notas) == 0): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>No se encontraron notas con los filtros seleccionados.
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Resultados (<?php echo count($notas); ?> registros)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="tablaNotas">
                            <thead class="table-light">
                                <tr>
                                    <?php if ($_SESSION['rol'] != 'Estudiante'): ?>
                                    <th>Estudiante</th>
                                    <?php endif; ?>
                                    <th>Asignatura</th>
                                    <th>Período</th>
                                    <th>Conocimiento</th>
                                    <th>Evidencia</th>
                                    <th>Producto</th>
                                    <th>Final</th>
                                    <th>Asistencia</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $suma_total = 0;
                                foreach ($notas as $nota): 
                                    $suma_total += $nota['nota_final'];
                                ?>
                                <tr>
                                    <?php if ($_SESSION['rol'] != 'Estudiante'): ?>
                                    <td>
                                        <small class="text-muted"><?php echo $nota['estudiante_codigo']; ?></small><br>
                                        <?php echo htmlspecialchars($nota['estudiante_nombre']); ?>
                                    </td>
                                    <?php endif; ?>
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
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="<?php echo $_SESSION['rol'] != 'Estudiante' ? '6' : '5'; ?>" class="text-end"><strong>Promedio General:</strong></td>
                                    <td colspan="3"><strong><?php echo number_format($suma_total / count($notas), 2); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportarExcel() {
            const tabla = document.getElementById('tablaNotas');
            let html = tabla.outerHTML;
            const blob = new Blob(['\ufeff' + html], {
                type: 'application/vnd.ms-excel'
            });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'reporte_notas_' + new Date().getTime() + '.xls';
            link.click();
        }
    </script>
</body>
</html>