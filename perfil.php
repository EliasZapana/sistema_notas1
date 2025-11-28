<?php
require_once 'config.php';
verificarSesion();

// Obtener información del usuario actual
$stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Si es estudiante, obtener información adicional
$estudiante_info = null;
if ($_SESSION['rol'] == 'Estudiante') {
    $stmt = $conn->prepare("SELECT * FROM estudiantes WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $estudiante_info = $stmt->fetch();
}

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Cambiar contraseña
    if (isset($_POST['cambiar_password'])) {
        $password_actual = $_POST['password_actual'];
        $nueva_password = $_POST['nueva_password'];
        $confirmar_password = $_POST['confirmar_password'];
        
        if (password_verify($password_actual, $usuario['password'])) {
            if ($nueva_password === $confirmar_password) {
                if (strlen($nueva_password) >= 6) {
                    $nueva_password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                    $stmt->execute([$nueva_password_hash, $_SESSION['usuario_id']]);
                    $mensaje = "Contraseña actualizada exitosamente";
                    $tipo_mensaje = "success";
                } else {
                    $mensaje = "La nueva contraseña debe tener al menos 6 caracteres";
                    $tipo_mensaje = "danger";
                }
            } else {
                $mensaje = "Las contraseñas nuevas no coinciden";
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "La contraseña actual es incorrecta";
            $tipo_mensaje = "danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #0d09e6ff 100%); }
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
        <h2 class="mb-4"><i class="bi bi-person me-2"></i>Mi Perfil</h2>
        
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
                        <h5 class="mb-0">Información Personal</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">Nombre Completo:</th>
                                <td><?php echo htmlspecialchars($usuario['nombre_completo']); ?></td>
                            </tr>
                            <tr>
                                <th>Usuario:</th>
                                <td><?php echo htmlspecialchars($usuario['usuario']); ?></td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                            </tr>
                            <tr>
                                <th>Rol:</th>
                                <td><span class="badge bg-primary"><?php echo $usuario['rol']; ?></span></td>
                            </tr>
                            <?php if ($estudiante_info): ?>
                            <tr>
                                <th>Código Estudiante:</th>
                                <td><?php echo htmlspecialchars($estudiante_info['codigo']); ?></td>
                            </tr>
                            <tr>
                                <th>Semestre:</th>
                                <td><?php echo $estudiante_info['semestre']; ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Cambiar Contraseña</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Contraseña Actual</label>
                                <input type="password" class="form-control" name="password_actual" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nueva Contraseña</label>
                                <input type="password" class="form-control" name="nueva_password" minlength="6" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirmar Nueva Contraseña</label>
                                <input type="password" class="form-control" name="confirmar_password" minlength="6" required>
                            </div>
                            <button type="submit" name="cambiar_password" class="btn btn-primary">
                                <i class="bi bi-key me-2"></i>Cambiar Contraseña
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>