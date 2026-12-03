<?php
// 1. VARIABLES DE CONFIGURACIÓN
$host = 'localhost'; 
$dbname = 'tecnostock';
$username = 'root';       
$password = '';           

// 2. BLOQUE DE SEGURIDAD (TRY - CATCH)
try {

    // 3. CREACIÓN DE LA CONEXIÓN CON PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        
        // Opción A: Manejo de errores
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        
        // Opción B: Modo de lectura por defecto
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        
        // Opción C: Consultas preparadas reales (Seguridad contra Inyección SQL)
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Si llega a este punto sin fallar, la variable $pdo ya tiene el "puente" activo y listo para usarse.

} catch (PDOException $e) {
    // Si algo sale mal.
    // die() detiene el programa e imprime el mensaje de error.
    die("Error de conexión a la base de datos: " . $e->getMessage());
}
?>
