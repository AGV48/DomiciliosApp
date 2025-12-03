<?php
require_once 'config/conexion.php';

// Manejar las peticiones AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'saveProduct':
            $persona = $_POST['persona'] ?? '';
            $producto = $_POST['producto'] ?? '';
            $cantidad = $_POST['cantidad'] ?? 0;
            
            try {
                // Verificar si ya existe este producto para esta persona hoy
                $stmt = $conexion->prepare(
                    "SELECT COUNT(*) FROM pedidos WHERE persona = ? AND pedido = ? AND fecha = CURRENT_DATE"
                );
                $stmt->execute([$persona, $producto]);
                $exists = $stmt->fetchColumn() > 0;
                
                if ($exists) {
                    // Actualizar cantidad existente
                    $stmt = $conexion->prepare(
                        "UPDATE pedidos SET cantidad = ? WHERE persona = ? AND pedido = ? AND fecha = CURRENT_DATE"
                    );
                    $stmt->execute([$cantidad, $persona, $producto]);
                } else {
                    // Insertar nuevo producto
                    $stmt = $conexion->prepare(
                        "INSERT INTO pedidos (persona, pedido, cantidad, fecha) VALUES (?, ?, ?, CURRENT_DATE)"
                    );
                    $stmt->execute([$persona, $producto, $cantidad]);
                }
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
            
        case 'deleteProduct':
            $persona = $_POST['persona'] ?? '';
            $producto = $_POST['producto'] ?? '';
            try {
                $stmt = $conexion->prepare("DELETE FROM pedidos WHERE persona = ? AND pedido = ? AND fecha = CURRENT_DATE");
                $stmt->execute([$persona, $producto]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
            
        case 'deletePerson':
            $persona = $_POST['persona'] ?? '';
            try {
                $stmt = $conexion->prepare("DELETE FROM pedidos WHERE persona = ? AND fecha = CURRENT_DATE");
                $stmt->execute([$persona]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
            
        case 'getProductSummary':
            try {
                $stmt = $conexion->prepare(
                    "SELECT pedido as name, SUM(cantidad)::integer as totalQuantity 
                     FROM pedidos 
                     WHERE fecha = CURRENT_DATE AND pedido IS NOT NULL AND pedido != '' 
                     GROUP BY pedido 
                     ORDER BY pedido"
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
    $stmt = $conexion->prepare("SELECT * FROM pedidos WHERE fecha = CURRENT_DATE ORDER BY persona");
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
        // Datos globales - ahora cada persona tiene múltiples productos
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
            // Limpiar datos existentes
            persons = [];
            
            // Usar datos JSON desde PHP en lugar de generar JavaScript dinámico
            const pedidosData = <?php echo json_encode($pedidos); ?>;
            
            // Agrupar pedidos por persona
            const pedidosGrouped = {};
            pedidosData.forEach(pedido => {
                const personName = pedido.persona;
                if (!pedidosGrouped[personName]) {
                    pedidosGrouped[personName] = [];
                }
                pedidosGrouped[personName].push({
                    product: pedido.pedido,
                    quantity: parseInt(pedido.cantidad)
                });
            });
            
            // Convertir a estructura de persons
            Object.keys(pedidosGrouped).forEach(personName => {
                const products = pedidosGrouped[personName].map(item => ({
                    selectedOption: item.product,
                    quantity: item.quantity,
                    total: 0
                }));
                
                persons.push({
                    name: personName,
                    products: products
                });
            });
            
            // Calcular totales para pedidos existentes
            persons.forEach((person, personIndex) => {
                person.products.forEach((product, productIndex) => {
                    calculateProductTotal(personIndex, productIndex);
                });
            });
            
            renderPersons();
        }

        function addPerson() {
            persons.push({
                name: '',
                products: [{
                    selectedOption: '',
                    quantity: 0,
                    total: 0
                }]
            });
            renderPersons();
        }

        function addProductToPerson(personIndex) {
            persons[personIndex].products.push({
                selectedOption: '',
                quantity: 0,
                total: 0
            });
            renderPersons();
        }

        function deleteProduct(personIndex, productIndex) {
            const person = persons[personIndex];
            const product = person.products[productIndex];
            
            // Si tiene datos, eliminar de la base de datos
            if (person.name && product.selectedOption) {
                fetch('index.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=deleteProduct&persona=${encodeURIComponent(person.name)}&producto=${encodeURIComponent(product.selectedOption)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadProductSummary();
                    }
                });
            }
            
            person.products.splice(productIndex, 1);
            
            // Si no quedan productos, eliminar la persona
            if (person.products.length === 0) {
                persons.splice(personIndex, 1);
            }
            
            renderPersons();
        }

        function deletePerson(personIndex) {
            const person = persons[personIndex];
            if (person.name) {
                // Eliminar todos los productos de esta persona de la base de datos
                fetch('index.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=deletePerson&persona=${encodeURIComponent(person.name)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadProductSummary();
                    }
                });
            }
            persons.splice(personIndex, 1);
            renderPersons();
        }

        function calculateProductTotal(personIndex, productIndex) {
            const person = persons[personIndex];
            const product = person.products[productIndex];
            const selectedProduct = options.find(opt => opt.name === product.selectedOption);
            if (selectedProduct && product.quantity) {
                product.total = selectedProduct.price * product.quantity;
            } else {
                product.total = 0;
            }
            renderPersons();
        }

        function saveProduct(personIndex, productIndex) {
            const person = persons[personIndex];
            const product = person.products[productIndex];
            
            if (person.name && product.selectedOption && product.quantity > 0) {
                fetch('index.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=saveProduct&persona=${encodeURIComponent(person.name)}&producto=${encodeURIComponent(product.selectedOption)}&cantidad=${product.quantity}`
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Save product response:', data); // Debug
                    if (data.success) {
                        loadProductSummary();
                    } else {
                        console.error('Error saving product:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Save product error:', error);
                });
            }
        }

        function renderPersons() {
            const container = document.getElementById('persons-container');
            container.innerHTML = '';
            
            persons.forEach((person, personIndex) => {
                const personContainer = document.createElement('div');
                personContainer.className = 'person-container';
                
                // Calcular total de la persona sumando todos los productos
                const totalPerson = person.products.reduce((sum, product) => {
                    return sum + (product.total || 0);
                }, 0);
                
                personContainer.innerHTML = `
                    <div class="person-header">
                        <input type="text" value="${person.name}" placeholder="Nombre de la persona" 
                               onblur="updatePersonName(${personIndex}, this.value)" class="person-name-input">
                        <div class="person-total">Total: $${(totalPerson / 1000).toFixed(3)}</div>
                        <button class="add-product-button" onclick="addProductToPerson(${personIndex})">+ Producto</button>
                        <button class="delete-person-button" onclick="deletePerson(${personIndex})">Eliminar Persona</button>
                    </div>
                    <div class="products-container" id="products-${personIndex}"></div>
                `;
                
                container.appendChild(personContainer);
                
                // Renderizar productos de esta persona
                const productsContainer = document.getElementById(`products-${personIndex}`);
                person.products.forEach((product, productIndex) => {
                    const productBox = document.createElement('div');
                    productBox.className = 'product-box';
                    
                    productBox.innerHTML = `
                        <select onchange="updateProductOption(${personIndex}, ${productIndex}, this.value); calculateProductTotal(${personIndex}, ${productIndex}); saveProduct(${personIndex}, ${productIndex})">
                            <option value="">Selecciona un producto</option>
                            ${options.map(opt => `<option value="${opt.name}" ${opt.name === product.selectedOption ? 'selected' : ''}>${opt.name}</option>`).join('')}
                        </select>
                        <input type="number" value="${product.quantity}" placeholder="Cantidad" 
                               oninput="updateProductQuantity(${personIndex}, ${productIndex}, this.value); calculateProductTotal(${personIndex}, ${productIndex}); saveProduct(${personIndex}, ${productIndex})">
                        <div class="product-total">$${(product.total / 1000).toFixed(3)}</div>
                        <button class="delete-product-button" onclick="deleteProduct(${personIndex}, ${productIndex})">×</button>
                    `;
                    
                    productsContainer.appendChild(productBox);
                });
            });
        }

        function updatePersonName(personIndex, value) {
            persons[personIndex].name = value;
        }

        function updateProductOption(personIndex, productIndex, value) {
            persons[personIndex].products[productIndex].selectedOption = value;
        }

        function updateProductQuantity(personIndex, productIndex, value) {
            persons[personIndex].products[productIndex].quantity = parseInt(value) || 0;
        }

        function loadProductSummary() {
            fetch('index.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=getProductSummary'
            })
            .then(response => response.json())
            .then(data => {
                console.log('Product Summary Data:', data); // Debug
                if (!data.error) {
                    productSummary = data;
                    renderProductSummary();
                } else {
                    console.error('Error loading product summary:', data.error);
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
            });
        }

        function renderProductSummary() {
            const summaryDiv = document.getElementById('product-summary');
            const summaryGrid = document.getElementById('summary-grid');
            
            if (productSummary && productSummary.length > 0) {
                summaryDiv.style.display = 'block';
                summaryGrid.innerHTML = productSummary.map(item => {
                    const productName = item.name || item.pedido || 'Producto sin nombre';
                    const quantity = item.totalQuantity || item.totalquantity || 0;
                    return `
                        <div class="summary-item">
                            <span class="summary-product">${productName}</span>
                            <span class="summary-quantity">${quantity} unidades</span>
                        </div>
                    `;
                }).join('');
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