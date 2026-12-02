CREATE TABLE IF NOT EXISTS skelbimu_sutapimas (
    dinges_id INT UNSIGNED NOT NULL,
    rastas_id INT UNSIGNED NOT NULL,
    dingusio_autorius_id VARCHAR(32) NOT NULL,
    rasto_autorius_id VARCHAR(32) NOT NULL,
    pranesta_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (dinges_id, rastas_id),
    INDEX idx_dingusio_autorius (dingusio_autorius_id),
    INDEX idx_rasto_autorius (rasto_autorius_id),
    FOREIGN KEY (dinges_id) REFERENCES skelbimas(skelbimas_id) ON DELETE CASCADE,
    FOREIGN KEY (rastas_id) REFERENCES skelbimas(skelbimas_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
