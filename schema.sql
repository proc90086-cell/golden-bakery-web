-- Base de datos del sistema de pedidos Golden Bakery
-- (La app también crea la tabla sola la primera vez que se abre.)
CREATE DATABASE IF NOT EXISTS golden_bakery;
USE golden_bakery;

CREATE TABLE IF NOT EXISTS pedidos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  cliente       VARCHAR(100) NOT NULL,
  telefono      VARCHAR(20)  NOT NULL,
  producto      VARCHAR(60)  NOT NULL,
  celebracion   VARCHAR(40)  NOT NULL,
  tema          VARCHAR(120),
  fecha_entrega DATE         NOT NULL,
  mensaje       VARCHAR(255),
  precio        DECIMAL(8,2) NOT NULL DEFAULT 0,
  estado        VARCHAR(20)  NOT NULL DEFAULT 'Pendiente',
  creado_en     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- Datos de ejemplo (opcional)
INSERT INTO pedidos (cliente, telefono, producto, celebracion, tema, fecha_entrega, mensaje, precio, estado) VALUES
('María Torres',  '933124242', 'Minitorta personalizada', 'Cumpleaños',  'Stitch',            '2026-12-05', 'Feliz cumpleaños, mamá', 45.00, 'Pendiente'),
('Luis Ramírez',  '987654321', 'Combo de celebración',    'Graduación',  'Verde y dorado',    '2026-12-12', '¡Felicidades, Ing. Luis!', 85.00, 'En preparación'),
('Ana Huamán',    '912345678', 'Cupcakes decorados',      'Aniversario', 'Corazón con cerezas','2026-12-02', '10 meses juntos',        30.00, 'Entregado');
