-- StyleStore - Programacion Web
-- Integrantes:
--   REYES LUNA GABRIELA - 20241578123
--   FARFAN MAURICIO ERICK - 20241578110
--   SUAREZ RINCON PEDRO - 20241578103
--   BALDERRAMA KAROL DANIELA - 20241578038

-- =============================================================
--  Migracion de la ENTREGA FINAL
--  Para quien YA tiene la base bd_stylestore importada y no quiere perder datos.
--  Agrega la baja logica de proveedores (estado_proveedor + proveedor.id_Estado_Prov).
--  Es seguro ejecutarlo una sola vez.
-- =============================================================

USE bd_stylestore;

-- 1) Tabla de estados del proveedor
CREATE TABLE IF NOT EXISTS estado_proveedor (
    id_Estado_Prov INT PRIMARY KEY AUTO_INCREMENT,
    Nombre VARCHAR(20) NOT NULL UNIQUE
);

INSERT INTO estado_proveedor (id_Estado_Prov, Nombre) VALUES
(1, 'Activo'), (2, 'Inactivo')
ON DUPLICATE KEY UPDATE Nombre = VALUES(Nombre);

-- 2) Columna en proveedor. La agrego permitiendo NULL, relleno los existentes como Activo,
--    y recien ahi la vuelvo NOT NULL y le pongo la llave foranea.
ALTER TABLE proveedor ADD COLUMN id_Estado_Prov INT NULL;

UPDATE proveedor
SET id_Estado_Prov = (SELECT id_Estado_Prov FROM estado_proveedor WHERE Nombre = 'Activo')
WHERE id_Estado_Prov IS NULL;

ALTER TABLE proveedor MODIFY COLUMN id_Estado_Prov INT NOT NULL;

ALTER TABLE proveedor
    ADD CONSTRAINT fk_proveedor_estado
    FOREIGN KEY (id_Estado_Prov) REFERENCES estado_proveedor(id_Estado_Prov);
