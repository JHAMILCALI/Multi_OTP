-- Crear tabla de usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `email` varchar(100),
  `telefono` varchar(20),
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp DEFAULT CURRENT_TIMESTAMP,
  `modificado_en` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla de cuentas bancarias
CREATE TABLE IF NOT EXISTS `cuentas_bancarias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `numero_cuenta` varchar(50) NOT NULL,
  `saldo` decimal(15,2) DEFAULT 0.00,
  `tipo_cuenta` varchar(30),
  `activa` tinyint(1) DEFAULT 1,
  `creada_en` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_cuenta` (`numero_cuenta`),
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabla de transferencias
CREATE TABLE IF NOT EXISTS `transferencias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cuenta_origen_id` int NOT NULL,
  `cuenta_destino_id` int NOT NULL,
  `monto` decimal(15,2) NOT NULL,
  `concepto` varchar(200),
  `estado` varchar(20) DEFAULT 'pendiente',
  `fecha_creacion` timestamp DEFAULT CURRENT_TIMESTAMP,
  `fecha_ejecucion` timestamp NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`cuenta_origen_id`) REFERENCES `cuentas_bancarias`(`id`),
  FOREIGN KEY (`cuenta_destino_id`) REFERENCES `cuentas_bancarias`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- TABLA DE AUDITORÍA (PRINCIPAL)
CREATE TABLE IF NOT EXISTS `auditoria` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `fecha_hora` timestamp DEFAULT CURRENT_TIMESTAMP,
  `usuario` varchar(50),
  `id_sesion` varchar(100),
  `direccion_ip` varchar(45),
  `user_agent` varchar(500),
  `modulo` varchar(50),
  `accion` varchar(100),
  `resultado` varchar(20),
  `descripcion` text,
  `datos_relevantes` json,
  `id_registro_afectado` int,
  `tipo_evento` varchar(50),
  `intento_fallido` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_usuario` (`usuario`),
  KEY `idx_fecha` (`fecha_hora`),
  KEY `idx_ip` (`direccion_ip`),
  KEY `idx_modulo` (`modulo`),
  KEY `idx_accion` (`accion`),
  KEY `idx_resultado` (`resultado`),
  KEY `idx_tipo_evento` (`tipo_evento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Datos iniciales de usuarios
INSERT INTO `usuarios` (`usuario`, `password`, `email`, `telefono`) VALUES
('ccuenca', '88d0d463da93aa62262e7d05ebe62014866d4f91', 'ccuenca@example.com', '555-1234'),
('admin', 'd033e22ae348aeb5660fc2140aec35850c4da997', 'admin@example.com', '555-5678');

-- Datos iniciales de cuentas bancarias
INSERT INTO `cuentas_bancarias` (`usuario_id`, `numero_cuenta`, `saldo`, `tipo_cuenta`) VALUES
(1, '1001-001-01', 5000.00, 'Corriente'),
(1, '1001-002-01', 10000.00, 'Ahorro'),
(2, '1002-001-01', 50000.00, 'Corriente');

COMMIT;
