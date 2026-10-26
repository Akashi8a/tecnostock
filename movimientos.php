<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$mensaje = '';

// Procesar el formulario de movimientos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_mov'])) {
    $id_producto = $_POST['id_producto'];
    $tipo = $_POST['tipo'];
    $cantidad = (int) $_POST['cantidad'];
    $observacion = trim($_POST['observacion']);
    $id_usuario = $_SESSION['id_usuario']; // El usuario responsable que inició sesión

    // Validar que la cantidad no sea negativa o cero
    if ($cantidad <= 0) {
        $mensaje = "<div class='alert alert-danger'>La cantidad debe ser mayor a cero.</div>";
    } else {
        try {
            // Iniciar la transacción para asegurar la integridad de los datos
            $conexion->beginTransaction();

            // 1. Consultar el stock actual del producto
            $stmtStock = $conexion->prepare("SELECT stock_actual FROM producto WHERE id_producto = :id FOR UPDATE");
            $stmtStock->execute([':id' => $id_producto]);
            $producto = $stmtStock->fetch(PDO::FETCH_ASSOC);

            $stock_actual = $producto['stock_actual'];
            $nuevo_stock = $stock_actual;

            // 2. Aplicar regla de negocio: no puede quedar stock negativo
            if ($tipo == 'SALIDA') {
                if ($stock_actual < $cantidad) {
                    throw new Exception("Error: No hay stock suficiente. Stock actual: $stock_actual");
                }
                $nuevo_stock -= $cantidad;
            } else {
                $nuevo_stock += $cantidad; // ENTRADA
            }

            // 3. Registrar el movimiento
            $stmtMov = $conexion->prepare("INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario) VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)");
            $stmtMov->execute([
                ':tipo' => $tipo,
                ':cantidad' => $cantidad,
                ':observacion' => $observacion,
                ':id_producto' => $id_producto,
                ':id_usuario' => $id_usuario
            ]);

            // 4. Actualizar el stock del producto automáticamente
            $stmtUpd = $conexion->prepare("UPDATE producto SET stock_actual = :nuevo_stock WHERE id_producto = :id_producto");
            $stmtUpd->execute([
                ':nuevo_stock' => $nuevo_stock,
                ':id_producto' => $id_producto
            ]);

            // Si todo sale bien, confirmar los cambios en la base de datos
            $conexion->commit();
            $mensaje = "<div class='alert alert-success'>Movimiento registrado y stock actualizado con éxito.</div>";

        } catch (Exception $e) {
            // Si hay un error (ej. falta de stock), revertir todos los cambios
            $conexion->rollBack();
            $mensaje = "<div class='alert alert-danger'>" . $e->getMessage() . "</div>";
        }
    }
}

// Consultar productos activos para el selector
$stmtProd = $conexion->query("SELECT id_producto, codigo, nombre, stock_actual FROM producto WHERE estado = 1");
$productos = $stmtProd->fetchAll(PDO::FETCH_ASSOC);

// Consultar el historial de movimientos
$stmtHistorial = $conexion->query("SELECT m.*, p.nombre AS producto, u.nombre AS usuario FROM movimiento m JOIN producto p ON m.id_producto = p.id_producto JOIN usuario u ON m.id_usuario = u.id_usuario ORDER BY m.fecha_hora DESC");
$movimientos = $stmtHistorial->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Movimientos - TecnoStock</title>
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
        <h2 class="mb-4">Entradas y Salidas de Inventario</h2>
        <?= $mensaje ?>

        <div class="card mb-4 shadow-sm">
            <div class="card-body">
                <form method="POST" action="" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Producto</label>
                        <select name="id_producto" class="form-select" required>
                            <option value="">Seleccione un producto...</option>
                            <?php foreach($productos as $prod): ?>
                                <option value="<?= $prod['id_producto'] ?>">
                                    <?= htmlspecialchars($prod['codigo'] . ' - ' . $prod['nombre']) ?> (Stock: <?= $prod['stock_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Tipo de Movimiento</label>
                        <select name="tipo" class="form-select" required>
                            <option value="ENTRADA">ENTRADA</option>
                            <option value="SALIDA">SALIDA</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Cantidad</label>
                        <input type="number" name="cantidad" class="form-control" min="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Observación</label>
                        <input type="text" name="observacion" class="form-control" placeholder="Ej: Compra a proveedor">
                    </div>
                    <div class="col-12">
                        <button type="submit" name="registrar_mov" class="btn btn-primary">Registrar Movimiento</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <h5 class="card-title">Historial de Movimientos</h5>
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Producto</th>
                            <th>Tipo</th>
                            <th>Cantidad</th>
                            <th>Usuario</th>
                            <th>Observación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($movimientos as $mov): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($mov['fecha_hora'])) ?></td>
                            <td><?= htmlspecialchars($mov['producto']) ?></td>
                            <td>
                                <span class="badge <?= $mov['tipo'] == 'ENTRADA' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $mov['tipo'] ?>
                                </span>
                            </td>
                            <td><?= $mov['cantidad'] ?></td>
                            <td><?= htmlspecialchars($mov['usuario']) ?></td>
                            <td><?= htmlspecialchars($mov['observacion']) ?></td>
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