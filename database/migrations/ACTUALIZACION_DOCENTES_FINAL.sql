-- Migracion aditiva e idempotente para el modulo de verificacion docente.
-- Selecciona primero la base de produccion correcta en phpMyAdmin.
-- No elimina ni modifica usuarios, roles, evaluaciones ni resultados.
-- Requiere el esquema existente con usuarios(id) y roles ya instalado.

CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(50) NOT NULL,
    description VARCHAR(255) NOT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS solicitudes_docentes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    estado ENUM(
        'correo_pendiente',
        'pendiente',
        'correcciones_solicitadas',
        'aprobada',
        'rechazada'
    ) NOT NULL DEFAULT 'correo_pendiente',
    institucion_nombre VARCHAR(200) NOT NULL,
    institucion_origen ENUM('photon', 'manual') NOT NULL,
    institucion_osm_id VARCHAR(80) NULL,
    pais VARCHAR(100) NOT NULL,
    region VARCHAR(120) NOT NULL,
    ciudad VARCHAR(120) NOT NULL,
    area_ensenanza VARCHAR(160) NOT NULL,
    modo_verificacion ENUM('documento', 'institucion') NOT NULL,
    tipo_acreditacion ENUM(
        'carne_institucional',
        'certificado_laboral_docente',
        'constancia_vinculacion',
        'carta_autorizacion'
    ) NULL,
    documento_ruta VARCHAR(80) NULL,
    documento_eliminar_pendiente VARCHAR(80) NULL,
    documento_mime VARCHAR(80) NULL,
    documento_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    documento_bytes INT UNSIGNED NULL,
    correo_token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    correo_token_expira_en DATETIME NULL,
    correo_verificado_en DATETIME NULL,
    consentimiento_en DATETIME NOT NULL,
    consentimiento_version VARCHAR(40) NOT NULL,
    consentimiento_texto TEXT NOT NULL,
    observacion_admin TEXT NULL,
    fuente_verificacion VARCHAR(500) NULL,
    decision_por BIGINT UNSIGNED NULL,
    decision_en DATETIME NULL,
    notificacion_admin_en DATETIME NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_solicitud_docente_usuario (usuario_id),
    UNIQUE KEY uq_solicitud_docente_token (correo_token_hash),
    KEY idx_solicitudes_docentes_estado_fecha (estado, creado_en),
    KEY idx_solicitudes_docentes_institucion (institucion_nombre),
    CONSTRAINT fk_solicitud_docente_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT fk_solicitud_docente_decision
        FOREIGN KEY (decision_por) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Una ejecucion parcial anterior puede haber creado la tabla antes de que
-- documento_eliminar_pendiente se añadiera al ciclo de reemplazo y limpieza.
SET @docente_cleanup_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'solicitudes_docentes'
      AND COLUMN_NAME = 'documento_eliminar_pendiente'
);
SET @docente_cleanup_ddl = IF(
    @docente_cleanup_column_exists = 0,
    'ALTER TABLE solicitudes_docentes ADD COLUMN documento_eliminar_pendiente VARCHAR(80) NULL AFTER documento_ruta',
    'SET @docente_noop = 1'
);
PREPARE docente_cleanup_stmt FROM @docente_cleanup_ddl;
EXECUTE docente_cleanup_stmt;
DEALLOCATE PREPARE docente_cleanup_stmt;

CREATE TABLE IF NOT EXISTS solicitudes_docentes_historial (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    solicitud_id BIGINT UNSIGNED NOT NULL,
    actor_usuario_id BIGINT UNSIGNED NULL,
    accion VARCHAR(50) NOT NULL,
    observacion TEXT NULL,
    fuente_verificacion VARCHAR(500) NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_historial_solicitud_fecha (solicitud_id, creado_en),
    KEY idx_historial_actor_fecha (actor_usuario_id, creado_en),
    CONSTRAINT fk_historial_solicitud_docente
        FOREIGN KEY (solicitud_id) REFERENCES solicitudes_docentes (id) ON DELETE CASCADE,
    CONSTRAINT fk_historial_actor_usuario
        FOREIGN KEY (actor_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO schema_migrations (version, description)
VALUES (
    '003_teacher_approval_final',
    'Estructura final idempotente de solicitudes e historial de verificacion docente'
);
