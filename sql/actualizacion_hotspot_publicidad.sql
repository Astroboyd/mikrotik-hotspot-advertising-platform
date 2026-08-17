USE hotspot_ads;

CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    level VARCHAR(30) NOT NULL DEFAULT 'info',
    module VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    context LONGTEXT NULL,
    ip_address VARCHAR(100) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hotspot_daily_terms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_key VARCHAR(128) NOT NULL UNIQUE,
    client_mac VARCHAR(50) NULL,
    client_ip VARCHAR(100) NULL,
    terms_accepted_at DATETIME NOT NULL,
    day_expires_at DATETIME NOT NULL,
    user_agent TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_day_expires_at (day_expires_at),
    INDEX idx_client_mac (client_mac),
    INDEX idx_client_ip (client_ip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hotspot_ad_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    view_id INT NOT NULL,
    client_key VARCHAR(128) NULL,
    token_hash CHAR(64) NOT NULL,
    required_seconds INT NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_token_hash (token_hash),
    INDEX idx_view_id (view_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hotspot_grants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    view_id INT NULL,
    client_mac VARCHAR(50) NULL,
    client_ip VARCHAR(100) NULL,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(100) NOT NULL,
    access_minutes INT NOT NULL DEFAULT 10,
    login_url TEXT NULL,
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_view_id (view_id),
    INDEX idx_client_mac (client_mac),
    INDEX idx_client_ip (client_ip),
    INDEX idx_username (username),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
