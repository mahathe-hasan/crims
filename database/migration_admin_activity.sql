-- CRIMS Pro — Admin Activity Log Migration (Additive & Safe)
-- Does NOT modify or drop any existing tables or records.

CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    admin_username VARCHAR(100) NOT NULL DEFAULT '',
    admin_name VARCHAR(150) NOT NULL DEFAULT '',
    action_type VARCHAR(40) NOT NULL,
    module VARCHAR(60) NOT NULL,
    description VARCHAR(500) NOT NULL,
    request_method VARCHAR(10) NOT NULL DEFAULT 'GET',
    request_uri VARCHAR(255) NOT NULL DEFAULT '',
    ip_address VARCHAR(64) NOT NULL DEFAULT '',
    user_agent VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_admin (admin_id),
    INDEX idx_activity_action (action_type),
    INDEX idx_activity_module (module),
    INDEX idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
