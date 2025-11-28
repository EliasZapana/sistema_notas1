<?php
require_once 'config.php';
verificarRol(['Administrador']);

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion == 'crear') {
        $usuario = $_POST['usuario'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $nombre = $_POST['nombre_completo'];
        $rol = $_POST['rol'];
        $email = $_POST['email'];
        
        try {
            $conn->beginTransaction();
            
            // Insertar usuario
            $stmt = $conn->prepare("INSERT INTO usuarios (usuario, password, nombre_completo, rol, email) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$usuario, $password, $nombre, $rol, $email]);
            $usuario_id = $conn->lastInsertId();
            
            // Si el rol es Estudiante, crear registro en tabla estudiantes
            if ($rol == 'Estudiante') {
                // Generar código automático para el estudiante
                $codigo = 'EST' . str_pad($usuario_id, 3, '0', STR_PAD_LEFT);
                $semestre = 1; // Semestre por defecto
                
                $stmt = $conn->prepare("INSERT INTO estudiantes (codigo, nombre_completo, semestre, email, usuario_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$codigo, $nombre, $semestre, $email, $usuario_id]);
            }
            
            $conn->commit();
            $mensaje = "Usuario creado exitosamente" . ($rol == 'Estudiante' ? " (se creó registro de estudiante automáticamente)" : "");
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $conn->rollBack();
            $mensaje = "Error: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
    
    if ($accion == 'editar') {
        try {
            $conn->beginTransaction();
            
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE usuarios SET usuario = ?, password = ?, nombre_completo = ?, rol = ?, email = ? WHERE id = ?");
                $stmt->execute([$_POST['usuario'], $password, $_POST['nombre_completo'], $_POST['rol'], $_POST['email'], $_POST['id']]);
            } else {
                $stmt = $conn->prepare("UPDATE usuarios SET usuario = ?, nombre_completo = ?, rol = ?, email = ? WHERE id = ?");
                $stmt->execute([$_POST['usuario'], $_POST['nombre_completo'], $_POST['rol'], $_POST['email'], $_POST['id']]);
            }
            
            // Si el usuario es estudiante, actualizar también la tabla estudiantes
            if ($_POST['rol'] == 'Estudiante') {
                $stmt = $conn->prepare("SELECT id FROM estudiantes WHERE usuario_id = ?");
                $stmt->execute([$_POST['id']]);
                $estudiante_existe = $stmt->fetch();
                
                if ($estudiante_existe) {
                    // Actualizar estudiante existente
                    $stmt = $conn->prepare("UPDATE estudiantes SET nombre_completo = ?, email = ? WHERE usuario_id = ?");
                    $stmt->execute([$_POST['nombre_completo'], $_POST['email'], $_POST['id']]);
                } else {
                    // Crear registro de estudiante si no existe
                    $codigo = 'EST' . str_pad($_POST['id'], 3, '0', STR_PAD_LEFT);
                    $semestre = 1;
                    $stmt = $conn->prepare("INSERT INTO estudiantes (codigo, nombre_completo, semestre, email, usuario_id) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$codigo, $_POST['nombre_completo'], $semestre, $_POST['email'], $_POST['id']]);
                }
            }
            
            $conn->commit();
            $mensaje = "Usuario actualizado exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $conn->rollBack();
            $mensaje = "Error al actualizar: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
    
    if ($accion == 'eliminar') {
        $id = $_POST['id'];
        if ($id == $_SESSION['usuario_id']) {
            $mensaje = "No puedes eliminar tu propio usuario";
            $tipo_mensaje = "danger";
        } else {
            try {
                $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
                $stmt->execute([$id]);
                $mensaje = "Usuario eliminado exitosamente";
                $tipo_mensaje = "success";
            } catch(PDOException $e) {
                $mensaje = "Error al eliminar";
                $tipo_mensaje = "danger";
            }
        }
    }
}

$stmt = $conn->query("SELECT * FROM usuarios ORDER BY fecha_registro DESC");
$usuarios = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #1810f8ff 100%); }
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
        <h2 class="mb-4"><i class="bi bi-person-badge me-2"></i>Gestión de Usuarios</h2>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalUsuario" onclick="limpiarFormulario()">
            <i class="bi bi-plus-circle me-2"></i>Nuevo Usuario
        </button>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Usuario</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Fecha Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usr): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($usr['usuario']); ?></td>
                                <td><?php echo htmlspecialchars($usr['nombre_completo']); ?></td>
                                <td><?php echo htmlspecialchars($usr['email']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $usr['rol'] == 'Administrador' ? 'danger' : 
                                            ($usr['rol'] == 'Docente' ? 'primary' : 'success'); 
                                    ?>">
                                        <?php echo $usr['rol']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usr['fecha_registro'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='editarUsuario(<?php echo json_encode($usr); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ($usr['id'] != $_SESSION['usuario_id']): ?>
                                    <button class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?php echo $usr['id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php endif; ?>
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
    <div class="modal fade" id="modalUsuario" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tituloModal">Nuevo Usuario</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="accion" id="accion" value="crear">
                        <input type="hidden" name="id" id="id">
                        
                        <div class="mb-3">
                            <label class="form-label">Usuario</label>
                            <input type="text" class="form-control" name="usuario" id="usuario" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contraseña</label>
                            <input type="password" class="form-control" name="password" id="password" minlength="6">
                            <small class="text-muted" id="password_help">Mínimo 6 caracteres</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" name="nombre_completo" id="nombre_completo" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rol</label>
                            <select class="form-select" name="rol" id="rol" required>
                                <option value="Administrador">Administrador</option>
                                <option value="Docente">Docente</option>
                                <option value="Estudiante">Estudiante</option>
                            </select>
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
                        <p>¿Está seguro de eliminar este usuario?</p>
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
            document.getElementById('tituloModal').textContent = 'Nuevo Usuario';
            document.querySelector('#modalUsuario form').reset();
            document.getElementById('password').required = true;
            document.getElementById('password_help').textContent = 'Mínimo 6 caracteres';
        }

        function editarUsuario(usr) {
            document.getElementById('accion').value = 'editar';
            document.getElementById('id').value = usr.id;
            document.getElementById('usuario').value = usr.usuario;
            document.getElementById('nombre_completo').value = usr.nombre_completo;
            document.getElementById('rol').value = usr.rol;
            document.getElementById('email').value = usr.email;
            document.getElementById('password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('password_help').textContent = 'Dejar en blanco para mantener la contraseña actual';
            document.getElementById('tituloModal').textContent = 'Editar Usuario';
            new bootstrap.Modal(document.getElementById('modalUsuario')).show();
        }

        function confirmarEliminar(id) {
            document.getElementById('id_eliminar').value = id;
            new bootstrap.Modal(document.getElementById('modalEliminar')).show();
        }
    </script>
</body>
</html>