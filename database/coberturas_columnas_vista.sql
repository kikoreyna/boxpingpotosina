-- Ejecutar una vez después de database/coberturas_csv.sql.
CREATE TABLE `transportadora_coberturas_vista` (
  `transportadora_id` int UNSIGNED NOT NULL,
  `columnas` text COLLATE utf8mb4_bin NOT NULL,
  PRIMARY KEY (`transportadora_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
