<?php
session_start();
require_once 'conexion.php';

$id_producto = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_producto > 0) {
    try {
        $sql = "UPDATE productos SET estado = 1 WHERE id_producto = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id_producto]);
    } catch (PDOException $e) {
        die("Error al reactivar el producto: " . $e->getMessage());
    }
}

header('Location: productos.php');
exit;