-- Ejecutar una sola vez en la base de datos existente.
CREATE TABLE `transportadora_coberturas` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `transportadora_id` int UNSIGNED NOT NULL,
  `postal` char(5) COLLATE utf8mb4_bin NOT NULL,
  `sucursal` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `plaza` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `estado` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `municipio` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `ciudad` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `colonia` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `cobertura` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cobertura_postal` (`postal`, `transportadora_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `transportadora_coberturas_cargas` (
  `transportadora_id` int UNSIGNED NOT NULL,
  `archivo` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `registros` int UNSIGNED NOT NULL,
  `cargado_por` int UNSIGNED NOT NULL,
  `cargado_at` datetime NOT NULL,
  PRIMARY KEY (`transportadora_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
