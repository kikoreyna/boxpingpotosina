-- Ejecutar una sola vez en la base de datos existente boxpingpotosina.
ALTER TABLE `salidas`
  MODIFY `cobertura` enum('domicilio','ocurre','domicilio_aliado') COLLATE utf8mb4_bin NOT NULL,
  ADD COLUMN `aliado_domicilio_id` int UNSIGNED DEFAULT NULL AFTER `cobertura`,
  ADD KEY `salida_aliado_domicilio` (`aliado_domicilio_id`);

CREATE TABLE `aliados_domicilio` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_bin NOT NULL,
  `direccion` varchar(180) COLLATE utf8mb4_bin NOT NULL,
  `postal` varchar(12) COLLATE utf8mb4_bin NOT NULL,
  `ciudad` varchar(80) COLLATE utf8mb4_bin NOT NULL,
  `estado` varchar(80) COLLATE utf8mb4_bin NOT NULL,
  `pais` varchar(40) COLLATE utf8mb4_bin NOT NULL,
  `telefono` varchar(40) COLLATE utf8mb4_bin DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `aliados_domicilio_transportadoras` (
  `aliado_domicilio_id` int UNSIGNED NOT NULL,
  `transportadora_id` int UNSIGNED NOT NULL,
  PRIMARY KEY (`aliado_domicilio_id`,`transportadora_id`),
  KEY `transportadora_aliado` (`transportadora_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

ALTER TABLE `salidas`
  ADD CONSTRAINT `salidas_aliado_domicilio_fk`
  FOREIGN KEY (`aliado_domicilio_id`) REFERENCES `aliados_domicilio` (`id`);
