-- Ejecutar una vez después de database/coberturas_transportadoras.sql.
ALTER TABLE `transportadora_coberturas`
  ADD COLUMN `dias` varchar(255) COLLATE utf8mb4_bin NOT NULL DEFAULT '',
  ADD COLUMN `actualizado_at` datetime DEFAULT NULL;

UPDATE `transportadora_coberturas` c
INNER JOIN `transportadora_coberturas_cargas` l ON l.transportadora_id = c.transportadora_id
SET c.actualizado_at = l.cargado_at;

ALTER TABLE `transportadora_coberturas_cargas`
  ADD COLUMN `tipo_carga` enum('completo','parcial') NOT NULL DEFAULT 'completo';

CREATE TABLE `transportadora_coberturas_config` (
  `transportadora_id` int UNSIGNED NOT NULL,
  `configuracion` text COLLATE utf8mb4_bin NOT NULL,
  PRIMARY KEY (`transportadora_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
