# TecnoStock - Sistema de Gestión de Inventario

Aplicación web desarrollada en PHP 8, MySQL (PDO) y Bootstrap 5 para centralizar el control de productos, stock crítico y trazabilidad de movimientos de inventario.

## Funcionalidades Principales
* Autenticación segura: Inicio de sesión con validación de credenciales encriptadas y control de sesiones.
* Gestión de Productos (CRUD): Registro con validación de código único, edición de datos, búsqueda en tiempo real (por código, nombre o categoría) y activación/desactivación lógica para preservar el historial.
* ontrol de Movimientos: Registro de entradas y salidas mediante transacciones SQL con actualización automática de stock y bloqueo de salidas mayores al disponible.
* Panel Resumen y Alertas: Indicadores clave (KPIs) y alertas visuales automáticas cuando el stock actual cae por debajo del stock mínimo.
* Accesibilidad: Control persistente mediante "localStorage" para ajustar el tamaño de fuente y lector de voz integrado para asistir la navegación.

## Requisitos del Entorno
* Servidor local XAMPP (Apache + MySQL/MariaDB) con PHP 8.0 o superior.
* Navegador web moderno.

## Instalación y Despliegue Local
1. Clona o descarga este repositorio dentro de la carpeta 'htdocs' de XAMPP (ej. C:\xampp\htdocs\TecnoStock).
2. Inicia los servicios Apache y MySQL desde el panel de control de XAMPP.
3. Abre http://localhost/phpmyadmin, crea una base de datos llamada "tecnostock".
4. Selecciona la base de datos "tecnostock", ve a la pestaña "Importar", selecciona el archivo "tecnostock.sql" incluido en este repositorio y haz clic en "Importar".
5. Verifica que las credenciales en "conexion.php" coincidan con tu entorno local (por defecto usuario root sin contraseña).
6. Accede desde tu navegador a "http://localhost/TecnoStock/login.php".

## Credenciales de Acceso (Prueba)
* **Correo electrónico: 'admin@tecnostock.cl'
* **Contraseña: 'password'
