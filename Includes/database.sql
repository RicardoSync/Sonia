CREATE DATABASE IF NOT EXISTS sonia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sonia;

-- 1. Tabla de Configuración de la Empresa (Datos fiscales y de contacto para el PDF)
CREATE TABLE IF NOT EXISTS empresa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    rfc VARCHAR(20) NOT NULL,
    direccion TEXT NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    ruta_logotipo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla de Clientes
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    correo VARCHAR(100) DEFAULT NULL,
    direccion TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla Principal de Presupuestos (Encabezado)
CREATE TABLE IF NOT EXISTS presupuestos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(50) NOT NULL UNIQUE, -- Ej: PRES-2026-001
    cliente_id INT NOT NULL,
    fecha DATE NOT NULL,
    validez_dias INT DEFAULT 15,
    estado ENUM('pendiente', 'aprobado', 'rechazado', 'pagado') DEFAULT 'pendiente',
    subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    descuento_tipo ENUM('porcentaje', 'monto') NOT NULL DEFAULT 'porcentaje', -- Descuento general
    descuento_valor DECIMAL(10, 2) NOT NULL DEFAULT 0.00, -- % o $ capturado
    descuento DECIMAL(10, 2) NOT NULL DEFAULT 0.00, -- Monto descontado antes de IVA
    impuesto DECIMAL(10, 2) NOT NULL DEFAULT 0.00, -- IVA u otro
    total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    observaciones TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla de Productos y Servicios (Catálogo)
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT DEFAULT NULL,
    tipo ENUM('producto', 'servicio') DEFAULT 'servicio',
    unidad VARCHAR(30) DEFAULT 'Servicio',
    precio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla de Detalle de Items del Presupuesto (Tus servicios y conceptos)
CREATE TABLE IF NOT EXISTS presupuesto_detalles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    presupuesto_id INT NOT NULL,
    producto_id INT DEFAULT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    descripcion TEXT NOT NULL, -- Ej: "Modificación de usuario SUPERVISOR de un POS del 2011"
    precio_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL, -- cantidad * precio_unitario
    FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla de Usuarios del Sistema (Acceso protegido a Sonia - cuenta única por correo)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    usuario VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'vendedor') NOT NULL DEFAULT 'admin',
    estado TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabla de Bitácora de Intentos de Login (Anti Fuerza Bruta y Honeypot)
CREATE TABLE IF NOT EXISTS login_intentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    usuario_intento VARCHAR(150) NOT NULL DEFAULT '',
    motivo VARCHAR(50) NOT NULL DEFAULT 'credenciales',
    exitoso TINYINT(1) NOT NULL DEFAULT 0,
    user_agent VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_ip_fecha (ip, created_at),
    INDEX idx_login_usr_fecha (usuario_intento, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabla de Pagos y Abonos de Presupuestos (Semanal, Quincenal, Mensual)
CREATE TABLE IF NOT EXISTS presupuesto_pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    folio_recibo VARCHAR(50) NOT NULL UNIQUE, -- Ej: REC-2026-001
    presupuesto_id INT NOT NULL,
    usuario_id INT DEFAULT NULL,
    fecha_pago DATE NOT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    periodicidad ENUM('semanal', 'quincenal', 'mensual') NOT NULL DEFAULT 'mensual',
    metodo_pago VARCHAR(50) NOT NULL DEFAULT 'Efectivo',
    referencia VARCHAR(100) DEFAULT NULL,
    notas TEXT DEFAULT NULL,
    saldo_anterior DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    saldo_restante DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_pagos_presupuesto (presupuesto_id),
    INDEX idx_pagos_fecha (fecha_pago)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabla de Configuración de API AdminWisp (Registro único limitado a id = 1)
CREATE TABLE IF NOT EXISTS api_adminwisp (
    id INT PRIMARY KEY DEFAULT 1,
    endpoint VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    subdominio VARCHAR(100) NOT NULL,
    id_usuario_admin INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabla de Ahorro personal (depósitos y retiros, independiente de ingresos)
CREATE TABLE IF NOT EXISTS ahorros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    tipo ENUM('deposito', 'retiro') NOT NULL DEFAULT 'deposito',
    monto DECIMAL(10, 2) NOT NULL,
    concepto VARCHAR(150) DEFAULT NULL,
    notas TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ahorros_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Datos de ejemplo iniciales para probar tu MVP hoy
-- -------------------------------------------------------------

-- Datos de tu empresa AdminWisp
INSERT INTO empresa (nombre, rfc, direccion, telefono, correo, ruta_logotipo) VALUES 
('AdminWisp - Servicios WISP e ISP Tecnológicos Generales', 'XAXX010101000', 'Tierra Blanca, Loreto, Zacatecas', '4960000000', 'contacto@adminwisp.cloud', 'assets/img/logo.png');

-- Usuario administrador inicial (Usuario: admin | Contraseña: admin123)
INSERT INTO usuarios (nombre, usuario, password, rol, estado) VALUES
('Administrador Sonia', 'admin', '$2y$12$fffdRV.FnyYttxin6Rc3/eFRyLklNtGMvigXAYMscNr.TlZQikxny', 'admin', 1);

-- Cliente de prueba
INSERT INTO clientes (nombre, telefono, correo, direccion) VALUES 
('Comercializadora Local', '4961112233', 'cliente@correo.com', 'Centro, Loreto, Zac.)');

-- Productos y servicios de prueba
INSERT INTO productos (codigo, nombre, descripcion, tipo, unidad, precio, estado) VALUES
('SRV-001', 'Soporte Técnico Especializado POS', 'Modificación y mantenimiento de sistemas punto de venta', 'servicio', 'Servicio', 900.00, 1),
('SRV-002', 'Viáticos / Traslado a Sitio', 'Viáticos y gasolina por traslado a domicilio del cliente', 'servicio', 'Servicio', 200.00, 1),
('PRD-001', 'Router Inalámbrico Dual Band', 'Equipo router Wi-Fi doble banda Gigabit configurado', 'producto', 'Pieza', 850.00, 1),
('SRV-003', 'Instalación de Enlace / Red Local', 'Cableado estructurado y configuración de red local', 'servicio', 'Servicio', 1500.00, 1);

-- Presupuesto de ejemplo (El tuyo de hoy)
INSERT INTO presupuestos (folio, cliente_id, fecha, estado, subtotal, impuesto, total, observaciones) VALUES 
('PRES-2026-001', 1, CURDATE(), 'pendiente', 1100.00, 0.00, 1100.00, 'Presupuesto por soporte técnico y viáticos.');

-- Items del presupuesto de ejemplo
INSERT INTO presupuesto_detalles (presupuesto_id, cantidad, descripcion, precio_unitario, subtotal) VALUES 
(1, 1, 'Modificación de usuario SUPERVISOR de POS del 2011', 900.00, 900.00),
(1, 1, 'Viáticos / Gasolina (Traslado a sitio)', 200.00, 200.00);
