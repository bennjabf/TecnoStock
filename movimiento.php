<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'conexion.php';

$error = '';
$id_producto = $_GET['id'] ?? null;

if (!$id_producto) {
    header('Location: productos.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = :id AND estado = 1");
    $stmt->execute([':id' => $id_producto]);
    $producto = $stmt->fetch();

    if (!$producto) {
        header('Location: productos.php');
        exit;
    }
} catch (PDOException $e) {
    die("Error al consultar el producto: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo        = $_POST['tipo'] ?? '';
    $cantidad    = intval($_POST['cantidad'] ?? 0);
    $observacion = trim($_POST['observacion'] ?? '');
    $id_usuario  = $_SESSION['usuario_id'];

    if (!in_array($tipo, ['entrada', 'salida'])) {
        $error = 'El tipo de movimiento debe ser Entrada o Salida.';
    } elseif ($cantidad <= 0) {
        $error = 'La cantidad debe ser un número entero mayor a cero.';
    } elseif ($tipo === 'salida' && $cantidad > $producto['stock_actual']) {
        $error = "Movimiento denegado: No hay suficiente stock disponible. Stock actual: {$producto['stock_actual']}.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Insertar el movimiento en la tabla movimientos
            $sql_mov = "INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario) 
                        VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)";
            $stmt_mov = $pdo->prepare($sql_mov);
            $stmt_mov->execute([
                ':tipo'        => $tipo,
                ':cantidad'    => $cantidad,
                ':observacion' => $observacion,
                ':id_producto' => $id_producto,
                ':id_usuario'  => $id_usuario
            ]);

            $nuevo_stock = ($tipo === 'entrada') 
                ? $producto['stock_actual'] + $cantidad 
                : $producto['stock_actual'] - $cantidad;

            $sql_stock = "UPDATE productos SET stock_actual = :nuevo_stock WHERE id_producto = :id";
            $stmt_stock = $pdo->prepare($sql_stock);
            $stmt_stock->execute([
                ':nuevo_stock' => $nuevo_stock,
                ':id'          => $id_producto
            ]);

            $pdo->commit();

            header('Location: productos.php?msg=movimiento_ok');
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Error al registrar el movimiento: ' . $e->getMessage();
        }
    }
}

$historial = [];
try {
    $stmt_hist = $pdo->prepare("SELECT * FROM movimientos WHERE id_producto = :id ORDER BY 1 DESC LIMIT 10");
    $stmt_hist->execute([':id' => $id_producto]);
    $historial = $stmt_hist->fetchAll();
} catch (PDOException $e) {
    $historial = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movimiento de Inventario - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color: #eef2f6;">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <!-- Tarjeta del Formulario -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Registrar Movimiento</h5>
                    <a href="productos.php" class="btn btn-sm btn-light">Volver al Catálogo</a>
                </div>
                <div class="card-body p-4">

                    <!-- Información del Producto -->
                    <div class="alert alert-secondary mb-3">
                        <div class="row">
                            <div class="col-6"><strong>Producto:</strong> <?= htmlspecialchars($producto['nombre']) ?></div>
                            <div class="col-6"><strong>Código:</strong> <?= htmlspecialchars($producto['codigo']) ?></div>
                        </div>
                        <hr class="my-2">
                        <div>
                            <strong>Stock Actual:</strong> 
                            <span class="badge bg-primary fs-6"><?= $producto['stock_actual'] ?> unidades</span>
                        </div>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form action="movimiento.php?id=<?= $id_producto ?>" method="POST">
                        <div class="mb-3">
                            <label for="tipo" class="form-label">Tipo de Movimiento *</label>
                            <select name="tipo" id="tipo" class="form-select" required>
                                <option value="entrada">Entrada (+ Sumar al stock)</option>
                                <option value="salida">Salida (- Restar del stock)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="cantidad" class="form-label">Cantidad *</label>
                            <input type="number" name="cantidad" id="cantidad" class="form-control" min="1" placeholder="Ej: 5" required>
                        </div>

                        <div class="mb-3">
                            <label for="observacion" class="form-label">Observación / Motivo</label>
                            <textarea name="observacion" id="observacion" class="form-control" rows="3" placeholder="Ej: Recepción de pedido, Venta cliente #104..."></textarea>
                        </div>

                        <div class="text-end">
                            <a href="productos.php" class="btn btn-secondary me-2">Cancelar</a>
                            <button type="submit" class="btn btn-info text-white">Guardar Movimiento</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Historial Reciente de Movimientos -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold text-secondary">Últimos Movimientos de este Producto</h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($historial)): ?>
                        <p class="text-muted text-center py-4 mb-0 small">Aún no hay movimientos registrados para este producto.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tipo</th>
                                        <th class="text-center">Cantidad</th>
                                        <th>Observación / Motivo</th>
                                        <?php if (isset($historial[0]['fecha'])): ?>
                                            <th>Fecha</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($historial as $mov): ?>
                                        <tr>
                                            <td>
                                                <?php if ($mov['tipo'] === 'entrada'): ?>
                                                    <span class="badge bg-success">Entrada (+)</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Salida (-)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center fw-bold">
                                                <?= ($mov['tipo'] === 'entrada' ? '+' : '-') . intval($mov['cantidad']) ?>
                                            </td>
                                            <td class="text-muted small">
                                                <?= !empty($mov['observacion']) ? htmlspecialchars($mov['observacion']) : '<em>Sin observación</em>' ?>
                                            </td>
                                            <?php if (isset($mov['fecha'])): ?>
                                                <td class="text-muted small text-nowrap">
                                                    <?= date('d/m/Y H:i', strtotime($mov['fecha'])) ?>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>