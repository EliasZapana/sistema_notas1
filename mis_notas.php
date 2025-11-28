<?php
require_once 'config.php';
verificarRol(['Estudiante']);

// Obtener ID del estudiante
$stmt = $conn->prepare("SELECT id FROM estudiantes WHERE usuario_id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$estudiante = $stmt->fetch();

if (!$estudiante) {
    die("Error: No se encontró información del estudiante");
}

$estudiante_id = $estudiante['id'];

// Obtener notas del estudiante
$stmt = $conn->prepare("
    SELECT n.*, 
           a.nombre as asignatura_nombre,
           a.codigo as asignatura_codigo,
           a.creditos
    FROM notas n
    INNER JOIN asignaturas a ON n.asignatura_id = a.id
    WHERE n.estudiante_id = ?
    ORDER BY n.periodo DESC, a.nombre
");
$stmt->execute([$estudiante_id]);
$notas = $stmt->fetchAll();

// Calcular promedio general
$promedio_general = 0;
if (count($notas) > 0) {
    $suma = array_sum(array_column($notas, 'nota_final'));
    $promedio_general = $suma / count($notas);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Notas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #0b1ae4ff 100%); }
        .card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-radius: 15px; }
        .badge-aprobado { background-color: #28a745; }
        .badge-desaprobado { background-color: #dc3545; }
        .promedio-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
        }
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
        <h2 class="mb-4"><i class="bi bi-journal-check me-2"></i>Mis Notas</h2>
        
        <div class="promedio-card text-center">
            <h4 class="mb-2">Promedio General</h4>
            <h1 class="display-3 mb-0"><?php echo number_format($promedio_general, 2); ?></h1>
            <p class="mb-0 mt-2">Total de asignaturas: <?php echo count($notas); ?></p>
        </div>

        <?php if (count($notas) == 0): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>Aún no tienes notas registradas.
            </div>
        <?php else: ?>
            <?php
            // Agrupar notas por período
            $notas_por_periodo = [];
            foreach ($notas as $nota) {
                $notas_por_periodo[$nota['periodo']][] = $nota;
            }
            ?>
            
            <?php foreach ($notas_por_periodo as $periodo => $notas_periodo): ?>
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-calendar3 me-2"></i>Período: <?php echo $periodo; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Asignatura</th>
                                        <th>Conocimiento</th>
                                        <th>Evidencia</th>
                                        <th>Producto</th>
                                        <th>Nota Final</th>
                                        <th>Asistencia</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($notas_periodo as $nota): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($nota['asignatura_nombre']); ?></strong><br>
                                            <small class="text-muted"><?php echo $nota['asignatura_codigo']; ?> - <?php echo $nota['creditos']; ?> créditos</small>
                                        </td>
                                        <td><?php echo number_format($nota['nota_conocimiento'], 2); ?></td>
                                        <td><?php echo number_format($nota['nota_evidencia'], 2); ?></td>
                                        <td><?php echo number_format($nota['nota_producto'], 2); ?></td>
                                        <td><strong><?php echo number_format($nota['nota_final'], 2); ?></strong></td>
                                        <td><?php echo $nota['asistencia']; ?>%</td>
                                        <td>
                                            <?php if ($nota['nota_final'] >= 10.5): ?>
                                                <span class="badge badge-aprobado"><i class="bi bi-check-circle me-1"></i>Aprobado</span>
                                            <?php else: ?>
                                                <span class="badge badge-desaprobado"><i class="bi bi-x-circle me-1"></i>Desaprobado</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-light">
                                        <td colspan="4" class="text-end"><strong>Promedio del período:</strong></td>
                                        <td colspan="3">
                                            <strong>
                                                <?php 
                                                $suma_periodo = array_sum(array_column($notas_periodo, 'nota_final'));
                                                echo number_format($suma_periodo / count($notas_periodo), 2);
                                                ?>
                                            </strong>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="reportes.php" class="btn btn-primary">
                <i class="bi bi-file-earmark-pdf me-2"></i>Generar Reporte PDF
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>