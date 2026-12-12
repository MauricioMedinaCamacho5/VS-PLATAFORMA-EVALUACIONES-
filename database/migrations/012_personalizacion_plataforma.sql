CREATE TABLE IF NOT EXISTS personalizacion_plataforma (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    navidad_activa TINYINT(1) NOT NULL DEFAULT 1,
    nieve_activa TINYINT(1) NOT NULL DEFAULT 1,
    cantidad_nieve TINYINT UNSIGNED NOT NULL DEFAULT 65,
    velocidad_nieve ENUM('suave','normal','rapida') NOT NULL DEFAULT 'normal',
    copo_logo TINYINT(1) NOT NULL DEFAULT 1,
    copo_favicon TINYINT(1) NOT NULL DEFAULT 1,
    fecha_fin DATE DEFAULT NULL,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO personalizacion_plataforma (
    id, navidad_activa, nieve_activa,
    cantidad_nieve, velocidad_nieve,
    copo_logo, copo_favicon, fecha_fin
)
VALUES (
    1, 1, 1, 65, 'normal', 1, 1, '2027-01-06'
)
ON DUPLICATE KEY UPDATE id = id;