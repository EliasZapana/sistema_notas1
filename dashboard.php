<?php
require_once 'config.php';
verificarSesion();

// Obtener estadísticas específicas para el docente
$stats = [];

if ($_SESSION['rol'] == 'Docente') {
    // Obtener número de asignaturas asignadas al docente
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM docente_asignatura WHERE docente_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['asignaturas'] = $stmt->fetch()['total'];
    
    // Obtener número de estudiantes en las asignaturas del docente
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT e.id) as total 
        FROM estudiantes e 
        INNER JOIN asignaturas a ON e.semestre = a.semestre 
        INNER JOIN docente_asignatura da ON a.id = da.asignatura_id 
        WHERE da.docente_id = ?
    ");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['estudiantes'] = $stmt->fetch()['total'];
    
    // Obtener número de notas registradas por el docente
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM notas n 
        INNER JOIN docente_asignatura da ON n.asignatura_id = da.asignatura_id 
        WHERE da.docente_id = ?
    ");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['notas'] = $stmt->fetch()['total'];
    
} elseif ($_SESSION['rol'] == 'Administrador') {
    // Estadísticas para administrador (mantener las originales)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM estudiantes");
    $stats['estudiantes'] = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM asignaturas");
    $stats['asignaturas'] = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM notas");
    $stats['notas'] = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM usuarios");
    $stats['usuarios'] = $stmt->fetch()['total'];
}

if ($_SESSION['rol'] == 'Estudiante') {
    // Código existente para estudiantes...
    $stmt = $conn->prepare("SELECT id FROM estudiantes WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $estudiante = $stmt->fetch();
    
    if ($estudiante) {
        $_SESSION['estudiante_id'] = $estudiante['id'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notas WHERE estudiante_id = ?");
        $stmt->execute([$estudiante['id']]);
        $stats['mis_notas'] = $stmt->fetch()['total'];
        
        $stmt = $conn->prepare("SELECT AVG(nota_final) as promedio FROM notas WHERE estudiante_id = ?");
        $stmt->execute([$estudiante['id']]);
        $stats['promedio'] = round($stmt->fetch()['promedio'] ?? 0, 2);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel General - Sistema de Notas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #2e50e8ff 0%, #3a21e0ff 100%);
        }
        body {
            background-color: #f0f3f5ff;
        }
        .navbar {
            background: var(--primary-gradient);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .sidebar {
            min-height: calc(100vh - 56px);
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
        }
        .sidebar .nav-link {
            color: #495057;
            padding: 12px 20px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: #f5fbffff;
            border-left-color: #667eea;
            color: #667eea;
        }
        .stat-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-mortarboard-fill me-2"></i>Sistema de Notas
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?php echo $_SESSION['nombre_completo']; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person me-2"></i>Mi Perfil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <nav class="nav flex-column py-3">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i>Panel General
                    </a>
                    
                    <?php if ($_SESSION['rol'] == 'Administrador' || $_SESSION['rol'] == 'Docente'): ?>
                        <?php if ($_SESSION['rol'] == 'Administrador'): ?>
                            <a class="nav-link" href="estudiantes.php">
                                <i class="bi bi-people-fill me-2"></i>Estudiantes
                            </a>
                            <a class="nav-link" href="asignaturas.php">
                                <i class="bi bi-book-fill me-2"></i>Asignaturas
                            </a>
                        <?php endif; ?>
                        <a class="nav-link" href="notas.php">
                            <i class="bi bi-journal-text me-2"></i>Notas
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($_SESSION['rol'] == 'Estudiante'): ?>
                        <a class="nav-link" href="mis_notas.php">
                            <i class="bi bi-journal-check me-2"></i>Mis Notas
                        </a>
                    <?php endif; ?>
                    
                    <a class="nav-link" href="reportes.php">
                        <i class="bi bi-file-earmark-bar-graph me-2"></i>Reportes
                    </a>
                    
                    <?php if ($_SESSION['rol'] == 'Administrador'): ?>
                        <a class="nav-link" href="usuarios.php">
                            <i class="bi bi-person-badge me-2"></i>Usuarios
                        </a>
                        <a class="nav-link" href="asignar_docentes.php">
                            <i class="bi bi-person-check me-2"></i>Asignar Docentes
                        </a>
                    <?php endif; ?>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 px-4 py-4">
                <h2 class="mb-4">Bienvenido, <?php echo $_SESSION['nombre_completo']; ?></h2>
                <p class="text-muted">Rol: <span class="badge bg-primary"><?php echo $_SESSION['rol']; ?></span></p>

                <div class="row g-4 mt-3">
                    <?php if ($_SESSION['rol'] == 'Administrador'): ?>
                        <!-- Estadísticas para Administrador -->
                        <div class="col-md-6 col-lg-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Estudiantes</h6>
                                            <h2 class="mb-0"><?php echo $stats['estudiantes']; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                            <i class="bi bi-people-fill"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Asignaturas</h6>
                                            <h2 class="mb-0"><?php echo $stats['asignaturas']; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                                            <i class="bi bi-book-fill"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Notas Registradas</h6>
                                            <h2 class="mb-0"><?php echo $stats['notas']; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                            <i class="bi bi-journal-text"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Usuarios</h6>
                                            <h2 class="mb-0"><?php echo $stats['usuarios']; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                                            <i class="bi bi-person-badge"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($_SESSION['rol'] == 'Docente'): ?>
                        <!-- Estadísticas específicas para Docente -->
                        <div class="col-md-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Mis Asignaturas</h6>
                                            <h2 class="mb-0"><?php echo $stats['asignaturas']; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                            <i class="bi bi-book-fill"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Mis Estudiantes</h6>
                                            <h2 class="mb-0"><?php echo $stats['estudiantes']; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                                            <i class="bi bi-people-fill"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Notas Registradas</h6>
                                            <h2 class="mb-0"><?php echo $stats['notas']; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                            <i class="bi bi-journal-text"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($_SESSION['rol'] == 'Estudiante'): ?>
                        <!-- Código existente para estudiantes -->
                        <div class="col-md-6 col-lg-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Mis Notas</h6>
                                            <h2 class="mb-0"><?php echo $stats['mis_notas'] ?? 0; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                            <i class="bi bi-journal-check"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Promedio General</h6>
                                            <h2 class="mb-0"><?php echo $stats['promedio'] ?? '0.00'; ?></h2>
                                        </div>
                                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                                            <i class="bi bi-graph-up"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-2">Estado</h6>
                                            <h2 class="mb-0">
                                                <?php if (($stats['promedio'] ?? 0) >= 10.5): ?>
                                                    <span class="text-success">Aprobado</span>
                                                <?php else: ?>
                                                    <span class="text-danger">En Proceso</span>
                                                <?php endif; ?>
                                            </h2>
                                        </div>
                                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                                            <i class="bi bi-check-circle"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Acceso Rápido</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <?php if ($_SESSION['rol'] == 'Administrador' || $_SESSION['rol'] == 'Docente'): ?>
                                        <?php if ($_SESSION['rol'] == 'Administrador'): ?>
                                            <div class="col-md-3">
                                                <a href="estudiantes.php" class="btn btn-outline-primary w-100 p-3">
                                                    <i class="bi bi-people-fill d-block mb-2" style="font-size: 2rem;"></i>
                                                    Estudiantes
                                                </a>
                                            </div>
                                            <div class="col-md-3">
                                                <a href="asignaturas.php" class="btn btn-outline-success w-100 p-3">
                                                    <i class="bi bi-book-fill d-block mb-2" style="font-size: 2rem;"></i>
                                                    Asignaturas
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <div class="col-md-3">
                                            <a href="notas.php" class="btn btn-outline-warning w-100 p-3">
                                                <i class="bi bi-journal-text d-block mb-2" style="font-size: 2rem;"></i>
                                                Notas
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <a href="reportes.php" class="btn btn-outline-info w-100 p-3">
                                                <i class="bi bi-file-earmark-bar-graph d-block mb-2" style="font-size: 2rem;"></i>
                                                Reportes
                                            </a>
                                        </div>
                                        <?php if ($_SESSION['rol'] == 'Administrador'): ?>
                                            <div class="col-md-3">
                                                <a href="asignar_docentes.php" class="btn btn-outline-secondary w-100 p-3">
                                                    <i class="bi bi-person-check d-block mb-2" style="font-size: 2rem;"></i>
                                                    Asignar Docentes
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php if ($_SESSION['rol'] == 'Estudiante'): ?>
                                        <div class="col-md-6">
                                            <a href="mis_notas.php" class="btn btn-outline-primary w-100 p-3">
                                                <i class="bi bi-journal-check d-block mb-2" style="font-size: 2rem;"></i>
                                                Mis Notas
                                            </a>
                                        </div>
                                        <div class="col-md-6">
                                            <a href="reportes.php" class="btn btn-outline-info w-100 p-3">
                                                <i class="bi bi-file-earmark-bar-graph d-block mb-2" style="font-size: 2rem;"></i>
                                                Reportes
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información adicional según el rol -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Información del Sistema</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($_SESSION['rol'] == 'Administrador'): ?>
                                    <p class="mb-2"><strong>Funciones disponibles:</strong></p>
                                    <ul>
                                        <li>Gestión completa de estudiantes, asignaturas y usuarios</li>
                                        <li>Asignación de docentes a asignaturas</li>
                                        <li>Registro y modificación de notas</li>
                                        <li>Generación de reportes detallados</li>
                                    </ul>
                                <?php elseif ($_SESSION['rol'] == 'Docente'): ?>
                                    <p class="mb-2"><strong>Funciones disponibles:</strong></p>
                                    <ul>
                                        <li>Registro de notas para sus asignaturas asignadas</li>
                                        <li>Visualización de estudiantes por asignatura</li>
                                        <li>Generación de reportes por asignatura</li>
                                        <li>Consulta de historial de notas</li>
                                    </ul>
                                <?php else: ?>
                                    <p class="mb-2"><strong>Funciones disponibles:</strong></p>
                                    <ul>
                                        <li>Consulta de tus notas personales</li>
                                        <li>Visualización de promedios por período</li>
                                        <li>Generación de reportes personales</li>
                                        <li>Seguimiento de tu rendimiento académico</li>
                                    </ul>
                                <?php endif; ?>
                                
                                <hr>
                                <small class="text-muted">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Sistema desarrollado para la gestión académica - <?php echo date('Y'); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>