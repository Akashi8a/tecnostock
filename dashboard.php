<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

// 1. Total de productos activos
$stmtTotal = $conexion->query("SELECT COUNT(*) FROM producto WHERE estado = 1");
$total_productos = $stmtTotal->fetchColumn();

// 2. Productos con stock bajo (alerta requerida)
$stmtStockBajo = $conexion->query("SELECT COUNT(*) FROM producto WHERE estado = 1 AND stock_actual < stock_minimo");
$total_alertas = $stmtStockBajo->fetchColumn();

// 3. Listado de productos críticos
$stmtCriticos = $conexion->query("SELECT codigo, nombre, stock_actual, stock_minimo FROM producto WHERE estado = 1 AND stock_actual < stock_minimo LIMIT 5");
$productos_criticos = $stmtCriticos->fetchAll(PDO::FETCH_ASSOC);

// 4. Últimos movimientos registrados
$stmtMovimientos = $conexion->query("SELECT m.tipo, m.cantidad, m.fecha_hora, p.nombre FROM movimiento m JOIN producto p ON m.id_producto = p.id_producto ORDER BY m.fecha_hora DESC LIMIT 5");
$ultimos_movimientos = $stmtMovimientos->fetchAll(PDO::FETCH_ASSOC);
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
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">TecnoStock</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link text-white me-2" href="productos.php">Productos</a>
                <a class="nav-link text-white" href="movimientos.php">Movimientos</a>
            </div>
            <div class="d-flex align-items-center">
                <span class="text-white me-3">Hola, <?= htmlspecialchars($_SESSION['nombre']) ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h2 class="mb-4">Resumen de Inventario</h2>
        
        <!-- Tarjetas de Indicadores -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card text-white bg-primary shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title">Productos Activos</h5>
                        <h2 class="display-4"><?= $total_productos ?></h2>
                        <p class="card-text">En el catálogo actual</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card text-white <?= $total_alertas > 0 ? 'bg-danger' : 'bg-success' ?> shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title">Alertas de Stock Bajo</h5>
                        <h2 class="display-4"><?= $total_alertas ?></h2>
                        <p class="card-text">Productos por debajo del mínimo</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Tabla de Stock Crítico -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0 text-danger">Atención Inmediata</h5>
                    </div>
                    <div class="card-body table-responsive">
                        <?php if (count($productos_criticos) > 0): ?>
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Producto</th>
                                        <th>Actual</th>
                                        <th>Mínimo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($productos_criticos as $critico): ?>
                                    <tr class="table-warning">
                                        <td><?= htmlspecialchars($critico['codigo']) ?></td>
                                        <td><?= htmlspecialchars($critico['nombre']) ?></td>
                                        <td class="fw-bold text-danger"><?= $critico['stock_actual'] ?></td>
                                        <td><?= $critico['stock_minimo'] ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted mb-0">No hay productos con stock crítico.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tabla de Últimos Movimientos -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Últimos Movimientos</h5>
                    </div>
                    <div class="card-body table-responsive">
                        <?php if (count($ultimos_movimientos) > 0): ?>
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Producto</th>
                                        <th>Tipo</th>
                                        <th>Cant.</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($ultimos_movimientos as $mov): ?>
                                    <tr>
                                        <td><?= date('d/m H:i', strtotime($mov['fecha_hora'])) ?></td>
                                        <td><?= htmlspecialchars($mov['nombre']) ?></td>
                                        <td>
                                            <span class="badge <?= $mov['tipo'] == 'ENTRADA' ? 'bg-success' : 'bg-danger' ?>">
                                                <?= $mov['tipo'] ?>
                                            </span>
                                        </td>
                                        <td><?= $mov['cantidad'] ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted mb-0">No hay movimientos recientes.</p>
                        <?php endif; ?>
                    </div>
                </div>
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