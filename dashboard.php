<?php
session_start();
// Validación de seguridad: expulsa al usuario si no hay sesión activa
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">TecnoStock</a>
            <div class="d-flex align-items-center">
                <span class="text-white me-3">
                    Usuario: <?= htmlspecialchars($_SESSION['nombre']) ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <h2>Panel de Control</h2>
                <p class="text-muted">Bienvenido al sistema de inventario. Desde aquí gestionaremos el catálogo.</p>
            </div>
        </div>
    </div>
</body>
</html>