<?php
$host = 'localhost';
$dbname = 'tecnostock';
$username = 'root'; // Usuario por defecto en XAMPP
$password = '';     // Contraseña por defecto en XAMPP (vacía)

try {
    $conexion = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    // Configurar PDO para que muestre los errores y podamos depurar fácilmente
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // echo "Conexión exitosa"; // Descomenta esta línea para probar
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>