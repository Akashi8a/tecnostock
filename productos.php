<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$mensaje = '';

// Registro de nuevos productos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar'])) {
    $codigo = trim($_POST['codigo']);
    $nombre = trim($_POST['nombre']);
    $precio = $_POST['precio'];
    $stock_minimo = $_POST['stock_minimo'];
    $id_categoria = 1;

    try {
        $stmt = $conexion->prepare("INSERT INTO producto (codigo, nombre, precio, stock_minimo, id_categoria) VALUES (:codigo, :nombre, :precio, :stock_minimo, :id_categoria)");
        $stmt->execute([
            ':codigo' => $codigo,
            ':nombre' => $nombre,
            ':precio' => $precio,
            ':stock_minimo' => $stock_minimo,
            ':id_categoria' => $id_categoria
        ]);
        $mensaje = "<div class='alert alert-success'>Producto registrado correctamente.</div>";
    } catch (PDOException $e) {
        $mensaje = "<div class='alert alert-danger'>Error: Es posible que el código ya exista. Verifica los datos.</div>";
    }
}

// Consultar productos registrados
$stmtListado = $conexion->query("SELECT p.*, c.nombre AS categoria FROM producto p JOIN categoria c ON p.id_categoria = c.id_categoria WHERE p.estado = 1");
$productos = $stmtListado->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Productos - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">TecnoStock</a>
            <a href="productos.php" class="nav-link text-white">Productos</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm ms-auto">Cerrar sesión</a>
        </div>
    </nav>

    <div class="container">
        <h2 class="mb-4">Gestión de Productos</h2>
        <?= $mensaje ?>

        <!-- Formulario de Registro -->
        <div class="card mb-4 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Nuevo Producto</h5>
                <form method="POST" action="" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Código Único</label>
                        <input type="text" name="codigo" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Nombre del Producto</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Precio</label>
                        <input type="number" name="precio" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Stock Mínimo</label>
                        <input type="number" name="stock_minimo" class="form-control" min="0" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="registrar" class="btn btn-success">Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Listado de Productos -->
        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <h5 class="card-title">Catálogo Actual</h5>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock Actual</th>
                            <th>Min.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($productos as $prod): ?>
                        <tr class="<?= $prod['stock_actual'] < $prod['stock_minimo'] ? 'table-warning' : '' ?>">
                            <td><?= htmlspecialchars($prod['codigo']) ?></td>
                            <td><?= htmlspecialchars($prod['nombre']) ?></td>
                            <td><?= htmlspecialchars($prod['categoria']) ?></td>
                            <td>$<?= number_format($prod['precio'], 0, ',', '.') ?></td>
                            <td><?= $prod['stock_actual'] ?></td>
                            <td><?= $prod['stock_minimo'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>