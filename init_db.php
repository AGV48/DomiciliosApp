<?php
require_once 'config/conexion.php';

echo "Inicializando base de datos...\n";

try {
    // Leer el archivo SQL
    $sql = file_get_contents('database_setup.sql');
    
    // Ejecutar las consultas
    $conexion->exec($sql);
    
    echo "✅ Base de datos inicializada correctamente\n";
    echo "✅ Tablas 'productos' y 'pedidos' creadas\n";
    echo "✅ Productos de ejemplo insertados\n";
    
    // Verificar que las tablas se crearon
    $stmt = $conexion->query("SELECT COUNT(*) as count FROM productos");
    $productCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "✅ Productos disponibles: $productCount\n";
    
} catch (Exception $e) {
    echo "❌ Error al inicializar la base de datos: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n🚀 La aplicación está lista para usar!\n";
echo "Abre http://localhost/domicilios/index.php en tu navegador\n";
?>