<?php
require_once 'config/conexion.php';

// Manejar las peticiones AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'savePedido':
            $nombre = $_POST['nombre'] ?? '';
            $producto = $_POST['producto'] ?? '';
            $cantidad = $_POST['cantidad'] ?? 0;
            $total = $_POST['total'] ?? 0;
            
            try {
                $stmt = $conexion->prepare(
                    "INSERT INTO pedidos (nombre, producto, cantidad, total, fecha) 
                     VALUES (?, ?, ?, ?, CURRENT_DATE) 
                     ON CONFLICT (nombre, fecha) 
                     DO UPDATE SET producto = ?, cantidad = ?, total = ?"
                );
                $stmt->execute([$nombre, $producto, $cantidad, $total, $producto, $cantidad, $total]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
            
        case 'deletePedido':
            $nombre = $_POST['nombre'] ?? '';
            try {
                $stmt = $conexion->prepare("DELETE FROM pedidos WHERE nombre = ? AND fecha = CURRENT_DATE");
                $stmt->execute([$nombre]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
            
        case 'getProductSummary':
            try {
                $stmt = $conexion->prepare(
                    "SELECT producto as name, SUM(cantidad) as totalQuantity 
                     FROM pedidos 
                     WHERE fecha = CURRENT_DATE AND producto IS NOT NULL AND producto != '' 
                     GROUP BY producto"
                );
                $stmt->execute();
                $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($summary);
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            exit;
    }
}

// Obtener productos disponibles
try {
    $stmt = $conexion->prepare("SELECT name, price FROM productos ORDER BY name");
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $productos = [];
    error_log("Error al obtener productos: " . $e->getMessage());
}

// Obtener pedidos del día actual
try {
    $stmt = $conexion->prepare("SELECT * FROM pedidos WHERE fecha = CURRENT_DATE ORDER BY nombre");
    $stmt->execute();
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $pedidos = [];
    error_log("Error al obtener pedidos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos Panadería</title>
    <link rel="stylesheet" href="front/styles/styles.css">
</head>
<body>
    <header class="header">
        <h1>Pedidos Panadería</h1>
        <nav class="nav-links">
            <a href="index.php" class="active-link">Pedidos</a>
            <a href="prices.php">Precios</a>
        </nav>
    </header>

    <main class="main-content">
        <button class="add-button" onclick="addPerson()">Agregar persona</button>
        
        <div class="headers">
            <span>Nombre</span>
            <span>Producto</span>
            <span>Cantidad</span>
            <span>Total</span>
        </div>
        
        <div id="persons-container">
            <!-- Los pedidos existentes se cargan aquí -->
        </div>

        <!-- Resumen de productos -->
        <div id="product-summary" class="product-summary" style="display: none;">
            <h3>Resumen del día - <span id="current-date"></span></h3>
            <div id="summary-grid" class="summary-grid"></div>
        </div>
    </main>

    <script>
        // Datos globales
        let persons = [];
        let options = <?php echo json_encode($productos); ?>;
        let productSummary = [];

        // Cargar pedidos existentes
        window.onload = function() {
            loadExistingPedidos();
            updateCurrentDate();
            loadProductSummary();
        };

        function loadExistingPedidos() {
            <?php foreach ($pedidos as $pedido): ?>
            persons.push({
                name: '<?php echo htmlspecialchars($pedido['nombre']); ?>',
                selectedOption: '<?php echo htmlspecialchars($pedido['producto']); ?>',
                quantity: <?php echo $pedido['cantidad']; ?>,
                total: <?php echo $pedido['total']; ?>
            });
            <?php endforeach; ?>
            renderPersons();
        }

        function addPerson() {
            persons.push({
                name: '',
                selectedOption: '',
                quantity: 0,
                total: 0
            });
            renderPersons();
        }

        function deletePerson(index) {
            const person = persons[index];
            if (person.name) {
                // Si tiene nombre, eliminar de la base de datos
                fetch('index.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=deletePedido&nombre=${encodeURIComponent(person.name)}`
                });
            }
            persons.splice(index, 1);
            renderPersons();
            loadProductSummary();
        }

        function calculateTotal(index) {
            const person = persons[index];
            const selectedProduct = options.find(opt => opt.name === person.selectedOption);
            if (selectedProduct && person.quantity) {
                person.total = selectedProduct.price * person.quantity;
                renderPersons();
            }
        }

        function savePedido(index) {
            const person = persons[index];
            if (person.name && person.selectedOption && person.quantity > 0) {
                fetch('index.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=savePedido&nombre=${encodeURIComponent(person.name)}&producto=${encodeURIComponent(person.selectedOption)}&cantidad=${person.quantity}&total=${person.total}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadProductSummary();
                    }
                });
            }
        }

        function renderPersons() {
            const container = document.getElementById('persons-container');
            container.innerHTML = '';
            
            persons.forEach((person, index) => {
                const personBox = document.createElement('div');
                personBox.className = 'person-box';
                
                personBox.innerHTML = `
                    <input type="text" value="${person.name}" placeholder="Nombre de la persona" 
                           onblur="updatePersonName(${index}, this.value); savePedido(${index})">
                    <select onchange="updatePersonOption(${index}, this.value); calculateTotal(${index}); savePedido(${index})">
                        <option value="">Selecciona una opción</option>
                        ${options.map(opt => `<option value="${opt.name}" ${opt.name === person.selectedOption ? 'selected' : ''}>${opt.name}</option>`).join('')}
                    </select>
                    <input type="number" value="${person.quantity}" placeholder="Cantidad" 
                           oninput="updatePersonQuantity(${index}, this.value); calculateTotal(${index}); savePedido(${index})">
                    <div class="total-delete">
                        <span>$${(person.total / 1000).toFixed(3)}</span>
                        <button class="delete-button" onclick="deletePerson(${index})">×</button>
                    </div>
                `;
                
                container.appendChild(personBox);
            });
        }

        function updatePersonName(index, value) {
            persons[index].name = value;
        }

        function updatePersonOption(index, value) {
            persons[index].selectedOption = value;
        }

        function updatePersonQuantity(index, value) {
            persons[index].quantity = parseInt(value) || 0;
        }

        function loadProductSummary() {
            fetch('index.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=getProductSummary'
            })
            .then(response => response.json())
            .then(data => {
                if (!data.error) {
                    productSummary = data;
                    renderProductSummary();
                }
            });
        }

        function renderProductSummary() {
            const summaryDiv = document.getElementById('product-summary');
            const summaryGrid = document.getElementById('summary-grid');
            
            if (productSummary.length > 0) {
                summaryDiv.style.display = 'block';
                summaryGrid.innerHTML = productSummary.map(item => `
                    <div class="summary-item">
                        <span class="summary-product">${item.name}</span>
                        <span class="summary-quantity">${item.totalQuantity} unidades</span>
                    </div>
                `).join('');
            } else {
                summaryDiv.style.display = 'none';
            }
        }

        function updateCurrentDate() {
            const today = new Date();
            const dateStr = today.toLocaleDateString('es-ES', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            document.getElementById('current-date').textContent = dateStr;
        }
    </script>
</body>
</html>