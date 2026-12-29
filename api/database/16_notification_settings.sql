-- Editable notification templates per organization

CREATE TABLE IF NOT EXISTS notification_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    event_key VARCHAR(80) NOT NULL,
    event_name VARCHAR(150) NOT NULL,
    audience ENUM('driver', 'admin') NOT NULL DEFAULT 'driver',
    is_inapp_enabled TINYINT(1) NOT NULL DEFAULT 1,
    is_push_enabled TINYINT(1) NOT NULL DEFAULT 1,
    title_template VARCHAR(180) NOT NULL,
    body_template VARCHAR(500) NOT NULL,
    placeholders_hint VARCHAR(255) NOT NULL DEFAULT '',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_org_notif_event (organization_id, event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

