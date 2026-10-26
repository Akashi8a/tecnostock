<?php
session_start();
require_once 'conexion.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $correo = trim($_POST['correo']);
    $clave = trim($_POST['clave']);

    // Validación del lado del servidor
    if (empty($correo) || empty($clave)) {
        $error = 'Por favor, completa todos los campos.';
    } else {
        // Consulta preparada para evitar inyecciones SQL
        $stmt = $conexion->prepare("SELECT id_usuario, nombre, clave, estado FROM usuario WHERE correo = :correo LIMIT 1");
        $stmt->bindParam(':correo', $correo);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            // Verificar contraseña encriptada y estado del usuario
            if ($usuario['estado'] == 1 && password_verify($clave, $usuario['clave'])) {
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre'] = $usuario['nombre'];
                header("Location: dashboard.php");
                exit;
            } else {
                $error = 'Credenciales incorrectas o usuario inactivo.';
            }
        } else {
            $error = 'Credenciales incorrectas o usuario inactivo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - TecnoStock</title>
    <!-- Vinculación de Bootstrap para interfaz responsiva sin CSS manual -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="text-center mb-4">TecnoStock</h3>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Correo electrónico</label>
                                <!-- Validación del lado del cliente (required) -->
                                <input type="email" name="correo" class="form-control" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contraseña</label>
                                <input type="password" name="clave" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Ingresar al inventario</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>