<?php
session_start();
require_once 'conexion.php';

// Validar sesión y recepción de parámetros
if (!isset($_SESSION['id_usuario']) || !isset($_GET['id']) || !isset($_GET['estado'])) {
    header("Location: productos.php");
    exit;
}

$id_producto = $_GET['id'];
$nuevo_estado = $_GET['estado'] == '1' ? 1 : 0;

try {
    $stmt = $conexion->prepare("UPDATE producto SET estado = :estado WHERE id_producto = :id");
    $stmt->execute([
        ':estado' => $nuevo_estado,
        ':id' => $id_producto
    ]);
} catch (PDOException $e) {
    // Manejo de errores
}

header("Location: productos.php");
exit;
?>