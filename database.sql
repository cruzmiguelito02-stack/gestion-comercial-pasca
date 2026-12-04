CREATE DATABASE IF NOT EXISTS gestion_comercial_pasca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_comercial_pasca;

CREATE TABLE IF NOT EXISTS productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  categoria VARCHAR(80) DEFAULT NULL,
  precio DECIMAL(12,2) NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  stock_minimo INT NOT NULL DEFAULT 5,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  total DECIMAL(12,2) NOT NULL,
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS detalle_ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (venta_id) REFERENCES ventas(id),
  FOREIGN KEY (producto_id) REFERENCES productos(id)
);

CREATE TABLE IF NOT EXISTS movimientos_inventario (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  tipo ENUM('ENTRADA','SALIDA') NOT NULL,
  cantidad INT NOT NULL,
  observacion VARCHAR(200),
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
);

INSERT INTO productos (nombre,categoria,precio,stock,stock_minimo)
SELECT 'Arroz 1 kg','Granos',4500,20,5
WHERE NOT EXISTS (SELECT 1 FROM productos WHERE nombre='Arroz 1 kg');
INSERT INTO productos (nombre,categoria,precio,stock,stock_minimo)
SELECT 'Aceite 1 L','Abarrotes',8500,12,4
WHERE NOT EXISTS (SELECT 1 FROM productos WHERE nombre='Aceite 1 L');
INSERT INTO productos (nombre,categoria,precio,stock,stock_minimo)
SELECT 'Azúcar 1 kg','Granos',4200,3,5
WHERE NOT EXISTS (SELECT 1 FROM productos WHERE nombre='Azúcar 1 kg');
