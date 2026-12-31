-- Apariencia propia por categoría (2026-12-31).
-- Aldo pidió poder elegir fondo, colores y letra de cada "carpeta"
-- (categoría) desde el panel, empezando por la del 14 de Febrero.
-- Solo ADD COLUMN: una categoría con tema_activo = 0 se ve igual que antes.

ALTER TABLE categorias
  ADD COLUMN tema_activo        TINYINT(1)   NOT NULL DEFAULT 0,
  ADD COLUMN tema_fondo_imagen  VARCHAR(255) DEFAULT NULL,
  ADD COLUMN tema_color_fondo   CHAR(7)      DEFAULT NULL,
  ADD COLUMN tema_color_texto   CHAR(7)      DEFAULT NULL,
  ADD COLUMN tema_color_boton   CHAR(7)      DEFAULT NULL,
  ADD COLUMN tema_fuente        VARCHAR(30)  DEFAULT NULL,
  ADD COLUMN tema_subtitulo     VARCHAR(150) DEFAULT NULL;
