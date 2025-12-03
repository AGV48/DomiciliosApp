-- Estructura de base de datos para la aplicación de pedidos de panadería

-- Tabla de productos
CREATE TABLE IF NOT EXISTS productos (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de pedidos
CREATE TABLE IF NOT EXISTS pedidos (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    producto VARCHAR(100),
    cantidad INTEGER DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0,
    fecha DATE DEFAULT CURRENT_DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(nombre, fecha)
);

-- Insertar algunos productos de ejemplo si no existen
INSERT INTO productos (name, price) VALUES 
    ('Pan Integral', 2500),
    ('Pan Blanco', 2000),
    ('Croissant', 3000),
    ('Galletas', 4000),
    ('Torta Chocolate', 15000),
    ('Empanadas', 2500),
    ('Donas', 3500)
ON CONFLICT (name) DO NOTHING;

-- Crear índices para optimizar consultas
CREATE INDEX IF NOT EXISTS idx_pedidos_fecha ON pedidos(fecha);
CREATE INDEX IF NOT EXISTS idx_pedidos_nombre ON pedidos(nombre);
CREATE INDEX IF NOT EXISTS idx_productos_name ON productos(name);