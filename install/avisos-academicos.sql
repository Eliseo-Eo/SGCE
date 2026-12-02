CREATE TABLE IF NOT EXISTS AvisosAcademicosCorreo (
    Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Evento VARCHAR(96) CHARACTER SET ascii NOT NULL,
    UsuarioId INT UNSIGNED NOT NULL,
    Destino ENUM('coordinacion','administracion','docente') NOT NULL,
    Asunto VARCHAR(255) NOT NULL,
    Html MEDIUMTEXT NULL,
    Texto MEDIUMTEXT NULL,
    ReintentarEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    EnviadoEn DATETIME NULL,
    CerradoEn DATETIME NULL,
    UNIQUE KEY unico_aviso_academico (Evento, UsuarioId),
    KEY idx_aviso_academico_pendiente (CerradoEn, ReintentarEn, Id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
