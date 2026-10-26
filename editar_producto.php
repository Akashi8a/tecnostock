<?php
session_start();
require_once 'conexion.php';

// Validar que exista la sesión y se reciba un ID válido
if (!isset($_SESSION['id_usuario']) || !isset($_GET['id'])) {
    header("Location: productos.php");
    exit;
}

$id_producto = $_GET['id'];
$mensaje = '';

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar'])) {
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $precio = $_POST['precio'];
    $stock_minimo = $_POST['stock_minimo'];
    $id_categoria = $_POST['id_categoria'];

    try {
        $stmt = $conexion->prepare("UPDATE producto SET nombre = :nombre, descripcion = :descripcion, precio = :precio, stock_minimo = :stock_minimo, id_categoria = :id_categoria WHERE id_producto = :id");
        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
            ':precio' => $precio,
            ':stock_minimo' => $stock_minimo,
            ':id_categoria' => $id_categoria,
            ':id' => $id_producto
        ]);
        // Redirigir al listado tras actualizar con éxito
        header("Location: productos.php");
        exit;
    } catch (PDOException $e) {
        $mensaje = "<div class='alert alert-danger'>Error al actualizar el producto. Verifica los datos.</div>";
    }
}

// Consultar los datos actuales del producto para llenar el formulario
$stmtProd = $conexion->prepare("SELECT * FROM producto WHERE id_producto = :id");
$stmtProd->execute([':id' => $id_producto]);
$producto = $stmtProd->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    header("Location: productos.php");
    exit;
}

// Consultar categorías activas para el menú desplegable
$stmtCat = $conexion->query("SELECT * FROM categoria WHERE estado = 1");
$categorias = $stmtCat->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Producto - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">TecnoStock</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link text-white me-2" href="productos.php">Productos</a>
                <a class="nav-link text-white" href="movimientos.php">Movimientos</a>
            </div>
            <div class="d-flex align-items-center">
                <span class="text-white me-3">Hola, <?= htmlspecialchars($_SESSION['nombre'] ?? 'Usuario') ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <h2 class="mb-4">Editar Producto: <?= htmlspecialchars($producto['codigo']) ?></h2>
                <?= $mensaje ?>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Nombre del Producto</label>
                                <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($producto['nombre']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Descripción</label>
                                <textarea name="descripcion" class="form-control" rows="3"><?= htmlspecialchars($producto['descripcion'] ?? '') ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Precio</label>
                                    <!-- Validación HTML5 para evitar precios negativos -->
                                    <input type="number" name="precio" class="form-control" value="<?= $producto['precio'] ?>" min="0" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Stock Mínimo</label>
                                    <input type="number" name="stock_minimo" class="form-control" value="<?= $producto['stock_minimo'] ?>" min="0" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Categoría</label>
                                    <select name="id_categoria" class="form-select" required>
                                        <?php foreach($categorias as $cat): ?>
                                            <option value="<?= $cat['id_categoria'] ?>" <?= $cat['id_categoria'] == $producto['id_categoria'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-3">
                                <a href="productos.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" name="actualizar" class="btn btn-primary">Guardar Cambios</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>