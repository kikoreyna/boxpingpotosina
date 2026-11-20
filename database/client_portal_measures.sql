ALTER TABLE `clientes`
  ADD COLUMN `ver_medidas_bodega_usa` tinyint(1) NOT NULL DEFAULT '0' AFTER `notas`,
  ADD COLUMN `ver_medidas_bodega_mex` tinyint(1) NOT NULL DEFAULT '0' AFTER `ver_medidas_bodega_usa`;
