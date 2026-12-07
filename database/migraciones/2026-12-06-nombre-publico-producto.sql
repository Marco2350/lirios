-- Migración 2026-12-06 — Nombre público opcional por producto
-- `nombre` sigue siendo interno (slug, panel). `nombre_publico` es el que la
-- clienta escribe a mano y SOLO se muestra en el sitio si tiene valor.
-- Segura de correr más de una vez.
ALTER TABLE productos
  ADD COLUMN IF NOT EXISTS nombre_publico VARCHAR(100) DEFAULT NULL AFTER nombre;
