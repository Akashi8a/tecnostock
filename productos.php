<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$mensaje = '';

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
        $mensaje = "<div class='alert alert-danger'>Error: Es posible que el código ya exista.</div>";
    }
}

// Lógica de búsqueda
$busqueda = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = "SELECT p.*, c.nombre AS categoria FROM producto p JOIN categoria c ON p.id_categoria = c.id_categoria";

if ($busqueda !== '') {
    // Filtramos por código, nombre del producto o nombre de la categoría
    $sql .= " WHERE p.codigo LIKE :q OR p.nombre LIKE :q OR c.nombre LIKE :q";
}

$sql .= " ORDER BY p.estado DESC, p.id_producto DESC";
$stmtListado = $conexion->prepare($sql);

if ($busqueda !== '') {
    $stmtListado->execute([':q' => "%$busqueda%"]);
} else {
    $stmtListado->execute();
}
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
        <h2 class="mb-4">Gestión de Productos</h2>
        <?= $mensaje ?>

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

        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">Catálogo Actual</h5>
                    <form method="GET" action="" class="d-flex w-50">
                        <input type="text" name="q" class="form-control me-2" placeholder="Buscar por código, nombre o categoría..." value="<?= htmlspecialchars($busqueda) ?>">
                        <button type="submit" class="btn btn-outline-primary">Buscar</button>
                        <?php if($busqueda): ?>
                            <a href="productos.php" class="btn btn-outline-secondary ms-2">Limpiar</a>
                        <?php endif; ?>
                    </form>
                </div>
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($productos as $prod): ?>
                        <tr class="<?= $prod['stock_actual'] < $prod['stock_minimo'] && $prod['estado'] == 1 ? 'table-warning' : '' ?> <?= $prod['estado'] == 0 ? 'text-muted' : '' ?>">
                            <td><?= htmlspecialchars($prod['codigo']) ?></td>
                            <td><?= htmlspecialchars($prod['nombre']) ?></td>
                            <td><?= htmlspecialchars($prod['categoria']) ?></td>
                            <td>$<?= number_format($prod['precio'], 0, ',', '.') ?></td>
                            <td><?= $prod['stock_actual'] ?> / <small><?= $prod['stock_minimo'] ?></small></td>
                            <td>
                                <?= $prod['estado'] == 1 ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?>
                            </td>
                            <td>
                                <!-- Botón de Editar -->
                                <a href="editar_producto.php?id=<?= $prod['id_producto'] ?>" class="btn btn-primary btn-sm me-1">Editar</a>
                                
                                <!-- Lógica de Activar/Desactivar que ya teníamos -->
                                <?php if($prod['estado'] == 1): ?>
                                    <a href="estado_producto.php?id=<?= $prod['id_producto'] ?>&estado=0" class="btn btn-warning btn-sm">Desactivar</a>
                                <?php else: ?>
                                    <a href="estado_producto.php?id=<?= $prod['id_producto'] ?>&estado=1" class="btn btn-success btn-sm">Activar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Controles de Accesibilidad -->
    <div class="position-fixed bottom-0 end-0 p-3 d-flex flex-column gap-2" style="z-index: 1050;">
        <div class="btn-group shadow">
            <button id="btnDisminuir" class="btn btn-dark" title="Disminuir texto">A-</button>
            <button id="btnNormal" class="btn btn-secondary" title="Texto normal">A</button>
            <button id="btnAumentar" class="btn btn-dark" title="Aumentar texto">A+</button>
        </div>
        <button id="btnVoz" class="btn btn-info shadow fw-bold">Activar Voz</button>
    </div>

    <script>
        // 1. Recuperar preferencias guardadas en el navegador
        let fontSize = parseFloat(localStorage.getItem('tamanoTexto')) || 1;
        let vozActivada = localStorage.getItem('estadoVoz') === 'true';

        const btnVoz = document.getElementById('btnVoz');
        const lector = new SpeechSynthesisUtterance();
        lector.lang = 'es-ES';

        // 2. Aplicar preferencias al cargar la página
        document.body.style.fontSize = fontSize + 'rem';
        actualizarBotonVoz();

        // 3. Controles de tamaño de texto
        document.getElementById('btnAumentar').addEventListener('click', () => {
            fontSize += 0.1;
            guardarTamano();
        });

        document.getElementById('btnDisminuir').addEventListener('click', () => {
            if (fontSize > 0.7) {
                fontSize -= 0.1;
                guardarTamano();
            }
        });

        document.getElementById('btnNormal').addEventListener('click', () => {
            fontSize = 1;
            guardarTamano();
        });

        function guardarTamano() {
            document.body.style.fontSize = fontSize + 'rem';
            localStorage.setItem('tamanoTexto', fontSize);
        }

        // 4. Control de voz
        btnVoz.addEventListener('click', () => {
            vozActivada = !vozActivada;
            localStorage.setItem('estadoVoz', vozActivada);
            actualizarBotonVoz();
            window.speechSynthesis.cancel();
        });

        function actualizarBotonVoz() {
            btnVoz.innerText = vozActivada ? 'Desactivar Voz' : 'Activar Voz';
            if (vozActivada) {
                btnVoz.classList.remove('btn-info');
                btnVoz.classList.add('btn-warning');
            } else {
                btnVoz.classList.remove('btn-warning');
                btnVoz.classList.add('btn-info');
            }
        }

        document.querySelectorAll('a, button, input, select').forEach(elemento => {
            elemento.addEventListener('focus', () => {
                if (vozActivada) {
                    let textoParaLeer = elemento.innerText || elemento.value || elemento.placeholder || elemento.name || 'Elemento interactivo';
                    if (textoParaLeer.trim() !== '') {
                        window.speechSynthesis.cancel();
                        lector.text = textoParaLeer;
                        window.speechSynthesis.speak(lector);
                    }
                }
            });
        });
    </script>
</body>
</html>