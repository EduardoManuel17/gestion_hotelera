-- =======================================================================================
-- SISTEMA DE GESTIÓN HOTELERA - ESQUEMA DE BASE DE DATOS
-- =======================================================================================
-- Descripción: Script DDL/DML para la inicialización de la estructura de datos y carga
-- de información semilla (seed data) para pruebas y operación inicial.
-- Motor: MySQL / MariaDB (InnoDB)
-- =======================================================================================

-- 1. CONFIGURACIÓN INICIAL DEL ENTORNO
-- Se elimina la base de datos previa para garantizar una instalación limpia y sin conflictos.
DROP DATABASE IF EXISTS gestion_hotelera;

-- Creación del esquema con cotejamiento compatible con caracteres latinos y emojis (UTF8MB4).
CREATE DATABASE gestion_hotelera CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_hotelera;

-- =======================================================================================
-- SECCIÓN A: DEFINICIÓN DE TABLAS (DDL)
-- =======================================================================================

-- TABLA: USUARIOS
-- Gestión de acceso y autenticación del personal (RBAC: Admin/Recepcionista).
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,       -- Identificador único para login
    password VARCHAR(255) NOT NULL,           -- Almacenamiento seguro (Hash Bcrypt/Argon2)
    rol ENUM('admin', 'recepcionista') DEFAULT 'recepcionista',
    estado TINYINT(1) DEFAULT 1,              -- Flag lógico: 1=Activo, 0=Bloqueado
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABLA: CATEGORÍAS
-- Catálogo de tipologías de habitación para segmentación de precios y capacidad.
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,              -- Ej: Suite Presidencial, Doble Twin
    descripcion TEXT,
    tarifa_base DECIMAL(10,2) NOT NULL,       -- Precio base por noche
    capacidad INT NOT NULL                    -- Aforo máximo permitido
);

-- TABLA: HABITACIONES (Inventario)
-- Registro físico de los cuartos del hotel asociados a una categoría.
CREATE TABLE habitaciones (
    id_habitacion INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(10) NOT NULL UNIQUE,       -- Identificador visual (Ej: "101", "PH-01")
    piso INT NOT NULL,
    estado ENUM('disponible', 'ocupada', 'limpieza', 'mantenimiento') DEFAULT 'disponible',
    imagen VARCHAR(255) DEFAULT 'default.jpg', -- Recurso gráfico referencial
    id_categoria INT NOT NULL,
    -- Integridad referencial: Categorización obligatoria
    FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
);

-- TABLA: CLIENTES
-- CRM básico para gestión de datos de huéspedes e historial.
CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    documento VARCHAR(20) NOT NULL UNIQUE,    -- Llave única de negocio (DNI/Pasaporte)
    telefono VARCHAR(20),
    email VARCHAR(100),
    direccion VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABLA: RESERVAS (Core del Sistema)
-- Transacciones principales que vinculan Clientes, Habitaciones y Usuarios.
CREATE TABLE reservas (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) UNIQUE,                -- Token de referencia para el cliente
    id_cliente INT NOT NULL,
    id_habitacion INT NOT NULL,
    id_usuario INT NOT NULL,                  -- Trazabilidad: Usuario que creó el registro
    fecha_entrada DATETIME NOT NULL,
    fecha_salida DATETIME NOT NULL,
    total_habitacion DECIMAL(10,2) NOT NULL,  -- Snapshot del costo de hospedaje al momento de reserva
    estado ENUM('pendiente', 'confirmada', 'cancelada', 'finalizada') DEFAULT 'pendiente',
    observaciones TEXT,                       -- Notas operativas internas
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Restricciones de Clave Foránea
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente),
    FOREIGN KEY (id_habitacion) REFERENCES habitaciones(id_habitacion),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
);

-- TABLA: SERVICIOS Y PRODUCTOS
-- Inventario de ítems adicionales facturables (Minibar, Room Service, Tours).
CREATE TABLE servicios (
    id_servicio INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    tipo ENUM('servicio', 'producto') DEFAULT 'producto', -- Diferenciación para logística
    imagen VARCHAR(255) DEFAULT NULL
);

-- TABLA: CONSUMOS
-- Tabla de detalle (Line Items) vinculada a una reserva específica.
CREATE TABLE consumos (
    id_consumo INT AUTO_INCREMENT PRIMARY KEY,
    id_reserva INT NOT NULL,
    id_servicio INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    total_consumo DECIMAL(10,2) NOT NULL,     -- Cálculo persistente (precio_unitario * cantidad)
    fecha_consumo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_reserva) REFERENCES reservas(id_reserva),
    FOREIGN KEY (id_servicio) REFERENCES servicios(id_servicio)
);

-- TABLA: PAGOS
-- Registro de transacciones financieras (Abonos y Liquidaciones).
CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_reserva INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL,
    fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notas TEXT,
    FOREIGN KEY (id_reserva) REFERENCES reservas(id_reserva)
);

-- TABLA: MANTENIMIENTOS
-- Gestión de incidencias técnicas y bloqueo de habitaciones por reparación.
CREATE TABLE mantenimientos (
    id_mantenimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_habitacion INT NOT NULL,
    descripcion_problema TEXT NOT NULL,
    fecha_inicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_fin DATETIME NULL,
    costo_reparacion DECIMAL(10,2) DEFAULT 0.00,
    tecnico_encargado VARCHAR(100),
    estado ENUM('pendiente', 'en_proceso', 'resuelto') DEFAULT 'pendiente',
    FOREIGN KEY (id_habitacion) REFERENCES habitaciones(id_habitacion)
);

-- =======================================================================================
-- SECCIÓN B: CARGA DE DATOS SEMILLA (DML)
-- =======================================================================================

-- 1. CATALOGO DE SERVICIOS Y PRODUCTOS
-- Poblado inicial del inventario para POS (Point of Sale).
INSERT INTO servicios (nombre, tipo, precio, imagen) VALUES 
-- Categoría: Alimentos y Bebidas
('Coca Cola 600ml', 'producto', 2.50, 'coca_cola.jpg'),
('Agua Mineral 1L', 'producto', 1.50, 'agua_mineral.jpg'),
('Cerveza Nacional', 'producto', 4.00, 'cerveza.jpg'),
('Hamburguesa Gourmet', 'producto', 12.00, 'hamburguesa.jpg'),
('Pizza Familiar', 'producto', 18.00, 'pizza.jpg'),
('Club Sandwich', 'producto', 9.50, 'club_sandwich.jpg'),
('Café Americano', 'producto', 3.00, 'cafe.jpg'),
('Botella Vino Tinto', 'producto', 25.00, 'vino.jpg'),
-- Categoría: Bienestar y Spa
('Masaje Relajante (50 min)', 'servicio', 45.00, 'masaje.jpg'),
('Acceso a Spa y Jacuzzi', 'servicio', 30.00, 'spa.jpg'),
('Clase de Yoga Matutina', 'servicio', 15.00, 'yoga.jpg'),
-- Categoría: Turismo
('City Tour Guiado', 'servicio', 20.00, 'tour_ciudad.jpg'),
('Renta de Bicicleta (Día)', 'servicio', 10.00, 'bicicleta.jpg'),
('Paseo a Caballo', 'servicio', 35.00, 'caballo.jpg'),
('Tour de Snorkel', 'servicio', 50.00, 'snorkeling.jpg'),
-- Categoría: Servicios de Habitación
('Servicio de Lavandería', 'servicio', 15.00, 'lavanderia.jpg'),
('Decoración Romántica', 'servicio', 60.00, 'romantica.jpg'),
('Cama Extra Plegable', 'servicio', 25.00, 'cama_extra.jpg'),
('Late Check-out (hasta 4PM)', 'servicio', 30.00, 'late_checkout.jpg'),
('Kit Amenidades Premium', 'producto', 8.00, 'amenidades.jpg');

-- 2. USUARIOS DEL SISTEMA (Corrección del Error #1452)
-- Se insertan los usuarios requeridos por las reservas de prueba.
-- La contraseña para ambos es: '123456'
INSERT INTO usuarios (nombre, apellido, email, password, rol, estado) VALUES
('Juan', 'Admin', 'admin@hotel.com', '$2y$10$Xw6.H5.d5.d5.d5.d5.d5.d5.d5.d5.d5', 'admin', 1),
('Maria', 'Recep', 'recepcion@hotel.com', '$2y$10$Xw6.H5.d5.d5.d5.d5.d5.d5.d5.d5.d5', 'recepcionista', 1);
-- NOTA: El hash anterior es un placeholder, asegúrate de registrar un usuario nuevo desde la web 
-- si este hash no funciona, o usa el registro de tu sistema.

-- 3. CATEGORÍAS DE ALOJAMIENTO
-- Definición de la estructura de precios base.
INSERT INTO categorias (nombre, tarifa_base, descripcion, capacidad) VALUES 
('Individual Standard', 50.00, 'Habitación cómoda para una persona, ideal para viajeros de negocios.', 1),
('Doble Twin', 85.00, 'Dos camas matrimoniales, perfecta para amigos o familias pequeñas.', 4),
('Matrimonial King', 95.00, 'Cama King Size, ideal para parejas.', 2),
('Suite Junior', 150.00, 'Espacio amplio con sala de estar y minibar.', 3),
('Suite Presidencial', 250.00, 'Lujo total, jacuzzi y vista panorámica.', 4);

-- 4. INVENTARIO DE HABITACIONES
-- Generación de la estructura física del hotel (mapeo piso/habitación).
INSERT INTO habitaciones (numero, id_categoria, piso, imagen, estado) VALUES 
-- Planta Baja / Piso 1
('101', 1, '1', 'sencilla.jpg', 'disponible'),
('102', 1, '1', 'sencilla.jpg', 'disponible'),
('103', 2, '1', 'doble.jpg', 'disponible'),
('104', 2, '1', 'doble.jpg', 'disponible'),
-- Planta Alta / Piso 2
('201', 3, '2', 'king.jpg', 'disponible'),
('202', 3, '2', 'king.jpg', 'disponible'),
('203', 4, '2', 'suite.jpg', 'disponible'),
-- Penthouse / Piso 3
('301', 5, '3', 'vista_mar.jpg', 'disponible'),
('302', 4, '3', 'suite.jpg', 'disponible'),
('303', 2, '3', 'familiar.jpg', 'disponible');

-- 5. CARTERA DE CLIENTES (Mock Data)
-- Datos ficticios para pruebas de visualización en listados.
INSERT INTO clientes (nombre, apellido, documento, telefono, email, direccion) VALUES 
('Laura', 'Martinez', 'DNI123456', '555-0101', 'laura@email.com', 'Av. Reforma 123, CDMX'),
('Pedro', 'Ramirez', 'DNI987654', '555-0202', 'pedro@email.com', 'Calle 60, Mérida'),
('Ana', 'Lopez', 'PASS555666', '555-0303', 'ana.lopez@email.com', 'Calle Sol, Madrid'),
('John', 'Smith', 'PASSUS999', '555-0404', 'john@usa.com', '1st Avenue, NY');

-- 6. HISTORIAL DE RESERVAS
-- Simulación de operaciones de negocio.
-- NOTA: Ahora funcionará porque los usuarios 1 y 2 ya existen.
INSERT INTO reservas (codigo, id_cliente, id_habitacion, id_usuario, fecha_entrada, fecha_salida, total_habitacion, estado, observaciones) VALUES 
-- Registro Histórico: Reserva Finalizada
('RES-00001', 1, 7, 1, DATE_SUB(NOW(), INTERVAL 1 MONTH), DATE_SUB(NOW(), INTERVAL 25 DAY), 750.00, 'finalizada', 'Cliente VIP, todo excelente.'),
-- Registro Activo: Huésped in-house
('RES-00002', 2, 5, 2, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY), 285.00, 'confirmada', 'Solicitó almohadas extra.'),
-- Registro Futuro: Reserva garantizada
('RES-00003', 3, 1, 2, DATE_ADD(NOW(), INTERVAL 10 DAY), DATE_ADD(NOW(), INTERVAL 15 DAY), 250.00, 'pendiente', 'Llegará tarde por la noche.'),
-- Registro Cancelado
('RES-00004', 4, 8, 1, DATE_ADD(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 7 DAY), 500.00, 'cancelada', 'Canceló por vuelo retrasado.');

-- 7. CONSUMOS ASOCIADOS
-- Detalle de facturación adicional para reservas existentes.
INSERT INTO consumos (id_reserva, id_servicio, cantidad, total_consumo) VALUES 
-- Cuenta de Laura (Reserva 1 - Cerrada)
(1, 9, 1, 45.00), -- Spa
(1, 7, 2, 6.00),  -- Cafetería
-- Cuenta de Pedro (Reserva 2 - Abierta)
(2, 5, 1, 18.00), -- Room Service
(2, 1, 2, 5.00),  -- Minibar
(2, 12, 1, 20.00); -- Concierge

-- 8. REGISTRO DE PAGOS
-- Trazabilidad financiera de ingresos.
INSERT INTO pagos (id_reserva, monto, metodo_pago, notas) VALUES 
-- Liquidación total (Reserva 1)
(1, 801.00, 'tarjeta', 'Pago total al checkout inc. consumos'),
-- Pago parcial / Depósito de garantía (Reserva 2)
(2, 142.50, 'transferencia', 'Anticipo para confirmar reserva');

-- 9. GESTIÓN DE MANTENIMIENTO E INCIDENCIAS
-- Simulación de reportes técnicos.
INSERT INTO mantenimientos (id_habitacion, descripcion_problema, estado, costo_reparacion) VALUES 
(4, 'Aire acondicionado gotea y hace ruido.', 'en_proceso', 0.00),
(2, 'Foco del baño fundido.', 'resuelto', 5.00);

-- 10. ACTUALIZACIÓN DE ESTADOS (CONSISTENCIA DE DATOS)
-- Sincronización del estado de las habitaciones según las operaciones simuladas.

-- Bloqueo por mantenimiento (Habitación 104)
UPDATE habitaciones SET estado = 'mantenimiento' WHERE id_habitacion = 4;

-- Ocupación por reserva activa (Habitación 201 - Pedro)
UPDATE habitaciones SET estado = 'ocupada' WHERE id_habitacion = 5;