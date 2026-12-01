<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'conexion.php';

$busqueda  = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;

try {
    $stmtCat = $pdo->query("SELECT id_categoria, nombre FROM categoria WHERE estado = 1 ORDER BY nombre ASC");
    $categorias = $stmtCat->fetchAll();

    $sql = "SELECT p.*, c.nombre AS categoria_nombre 
            FROM productos p 
            LEFT JOIN categoria c ON p.id_categoria = c.id_categoria 
            WHERE p.estado = 1";
    $params = [];

    if (!empty($busqueda)) {
        $sql .= " AND (p.codigo LIKE :buscar1 OR p.nombre LIKE :buscar2)";
        $params[':buscar1'] = '%' . $busqueda . '%';
        $params[':buscar2'] = '%' . $busqueda . '%';
    }

    if ($categoria > 0) {
        $sql .= " AND p.id_categoria = :categoria";
        $params[':categoria'] = $categoria;
    }

    $sql .= " ORDER BY p.nombre ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error en la consulta: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoStock - Catálogo de Productos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .navbar-brand { font-weight: bold; font-size: 1.5rem; }
        .table-dark-header th { background-color: #212529; color: #ffffff; }
    </style>
</head>
<body style="background-color: #eef2f6;">

<!-- Barra de navegación superior -->
<nav class="navbar navbar-dark shadow-sm px-4 mb-4" style="background-color: #0f172a;">
    <div class="container-fluid">
        <a class="navbar-brand" href="productos.php">TecnoStock</a>
        <div class="d-flex align-items-center">
            <span class="text-white me-3">
                Hola, <strong><?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador TecnoStock'); ?></strong>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
        </div>
    </div>
</nav>

<div class="container pb-5">

    <!-- Encabezado y botones de acción -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-secondary">Catálogo de Productos</h2>
        <div>
            <a href="productos_inactivos.php" class="btn btn-outline-secondary me-2">Ver Desactivados</a>
            <a href="agregar_producto.php" class="btn btn-success fw-semibold">+ Nuevo Producto</a>
        </div>
    </div>

<?php
    $total_productos = count($productos);
    $total_unidades = 0;
    $stock_bajo_count = 0;
    foreach ($productos as $p) {
        $total_unidades += $p['stock_actual'];
        if ($p['stock_actual'] < $p['stock_minimo']) {
            $stock_bajo_count++;
        }
    }
?>
<!-- Resumen rápido (KPIs) -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-primary border-4">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Productos Activos</div>
                    <div class="fs-4 fw-bold text-dark"><?php echo $total_productos; ?></div>
                </div>
                <i class="bi bi-box-seam fs-2 text-primary opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-success border-4">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Unidades en Stock</div>
                    <div class="fs-4 fw-bold text-dark"><?php echo $total_unidades; ?></div>
                </div>
                <i class="bi bi-layers fs-2 text-success opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-danger border-4">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Alertas Stock Bajo</div>
                    <div class="fs-4 fw-bold <?php echo $stock_bajo_count > 0 ? 'text-danger' : 'text-dark'; ?>">
                        <?php echo $stock_bajo_count; ?>
                    </div>
                </div>
                <i class="bi bi-exclamation-triangle fs-2 text-danger opacity-50"></i>
            </div>
        </div>
    </div>
</div>

    <!-- Barra de búsqueda y filtro por categoría -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="productos.php" method="GET" class="row g-2">
                <div class="col-md-7">
                    <input type="text" name="buscar" class="form-control" 
                           placeholder="Buscar por código o nombre..." 
                           value="<?php echo htmlspecialchars($busqueda); ?>">
                </div>
                <div class="col-md-3">
                    <select name="categoria" class="form-select" onchange="this.form.submit()">
                        <option value="0">Todas las categorías</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id_categoria']; ?>" 
                                <?php echo ($categoria === intval($cat['id_categoria'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Buscar</button>
                    <?php if (!empty($busqueda) || $categoria > 0): ?>
                        <a href="productos.php" class="btn btn-outline-secondary">Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de productos -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark-header">
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th class="text-center">Stock Actual</th>
                            <th class="text-center">Stock Mín.</th>
                            <th class="text-center">Estado Stock</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($productos)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    No se encontraron productos registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($productos as $prod): ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <span class="badge bg-light text-dark border font-monospace fs-6">
                                            <?php echo htmlspecialchars($prod['codigo']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($prod['nombre']); ?></div>
                                        <?php if (!empty($prod['descripcion'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($prod['descripcion']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo htmlspecialchars($prod['categoria_nombre'] ?? 'Sin Categoría'); ?>
                                        </span>
                                    </td>
                                    <td>$<?php echo number_format($prod['precio'], 0, ',', '.'); ?></td>
                                    <td class="text-center fw-bold"><?php echo $prod['stock_actual']; ?></td>
                                    <td class="text-center text-muted"><?php echo $prod['stock_minimo']; ?></td>
                                    <td class="text-center">
                                        <?php if ($prod['stock_actual'] < $prod['stock_minimo']): ?>
                                            <span class="badge bg-danger px-3 py-2">⚠️ Stock Bajo</span>
                                        <?php else: ?>
                                            <span class="badge bg-success px-3 py-2">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1 text-nowrap">
                                            <a href="editar_producto.php?id=<?php echo $prod['id_producto']; ?>" 
                                               class="btn btn-sm btn-warning fw-semibold text-dark mb-1">
                                                Editar
                                            </a>
                                            <a href="movimiento.php?id=<?php echo $prod['id_producto']; ?>" 
                                               class="btn btn-sm btn-info text-white fw-semibold mb-1">
                                                Stock +/-
                                            </a>
                                            <a href="desactivar_producto.php?id=<?php echo $prod['id_producto']; ?>" 
                                               class="btn btn-sm btn-danger fw-semibold mb-1"
                                               onclick="return confirm('¿Está seguro de que desea desactivar este producto?');">
                                                Desactivar
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>