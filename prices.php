<?php
require_once 'config/conexion.php';

// Manejar las peticiones para actualizar/agregar productos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'saveProduct':
            $id = $_POST['id'] ?? null;
            $name = trim($_POST['name'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            
            if (empty($name) || $price <= 0) {
                echo json_encode(['success' => false, 'error' => 'Nombre y precio son requeridos']);
                exit;
            }
            
            try {
                if ($id) {
                    // Actualizar producto existente
                    $stmt = $conexion->prepare("UPDATE productos SET name = ?, price = ? WHERE id = ?");
                    $stmt->execute([$name, $price, $id]);
                } else {
                    // Crear nuevo producto
                    $stmt = $conexion->prepare("INSERT INTO productos (name, price) VALUES (?, ?)");
                    $stmt->execute([$name, $price]);
                }
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
            
        case 'deleteProduct':
            $id = $_POST['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'ID requerido']);
                exit;
            }
            
            try {
                $stmt = $conexion->prepare("DELETE FROM productos WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
    }
}

// Obtener todos los productos
try {
    $stmt = $conexion->prepare("SELECT * FROM productos ORDER BY name");
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $productos = [];
    error_log("Error al obtener productos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Precios - Panadería</title>
    <link rel="stylesheet" href="front/styles/styles.css">
</head>
<body>
    <header class="header">
        <h1>Gestión de Precios</h1>
        <nav class="nav-links">
            <a href="index.php">Pedidos</a>
            <a href="prices.php" class="active-link">Precios</a>
        </nav>
    </header>

    <div class="price-container">
        <h2>Agregar/Editar Producto</h2>
        <form class="product-form" id="productForm">
            <input type="hidden" id="productId">
            <div class="form-group">
                <label for="productName">Nombre del Producto</label>
                <input type="text" id="productName" required>
            </div>
            <div class="form-group">
                <label for="productPrice">Precio (COP)</label>
                <input type="number" id="productPrice" step="100" required>
            </div>
            <button type="submit" class="save-button">Guardar</button>
        </form>

        <h2>Lista de Productos</h2>
        <div class="product-list">
            <div class="product-header">
                <span>Producto</span>
                <span>Precio</span>
                <span>Acciones</span>
            </div>
            <div id="productsList">
                <?php foreach ($productos as $producto): ?>
                <div class="product-item" data-id="<?php echo $producto['id']; ?>">
                    <span><?php echo htmlspecialchars($producto['name']); ?></span>
                    <span class="price-display">$<?php echo number_format($producto['price'], 0, ',', '.'); ?></span>
                    <div>
                        <button class="edit-button" onclick="editProduct(<?php echo $producto['id']; ?>, '<?php echo htmlspecialchars($producto['name']); ?>', <?php echo $producto['price']; ?>)">
                            Editar
                        </button>
                        <button class="delete-button" onclick="deleteProduct(<?php echo $producto['id']; ?>)">
                            Eliminar
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('productForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const id = document.getElementById('productId').value;
            const name = document.getElementById('productName').value;
            const price = document.getElementById('productPrice').value;
            
            if (!name.trim() || !price || parseFloat(price) <= 0) {
                alert('Por favor ingrese un nombre y precio válidos');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'saveProduct');
            if (id) formData.append('id', id);
            formData.append('name', name);
            formData.append('price', price);
            
            fetch('prices.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(id ? 'Producto actualizado correctamente' : 'Producto agregado correctamente');
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                alert('Error al guardar el producto');
                console.error('Error:', error);
            });
        });

        function editProduct(id, name, price) {
            document.getElementById('productId').value = id;
            document.getElementById('productName').value = name;
            document.getElementById('productPrice').value = price;
            document.getElementById('productName').focus();
        }

        function deleteProduct(id) {
            if (!confirm('¿Está seguro de que desea eliminar este producto?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'deleteProduct');
            formData.append('id', id);
            
            fetch('prices.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Producto eliminado correctamente');
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                alert('Error al eliminar el producto');
                console.error('Error:', error);
            });
        }

        function clearForm() {
            document.getElementById('productId').value = '';
            document.getElementById('productName').value = '';
            document.getElementById('productPrice').value = '';
        }
    </script>
</body>
</html>