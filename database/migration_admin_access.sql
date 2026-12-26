-- ============================================================
-- CRIMS Pro: Granular Admin Module Permissions (Stealth Mode)
-- Strictly additive: does not alter or delete any existing tables/data.
-- Existing admins without a row here automatically remain Super Admins.
-- ============================================================

CREATE TABLE IF NOT EXISTS `admin_access` (
    `admin_id` INT(11) NOT NULL,
    `is_super_admin` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `permissions` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`admin_id`),
    CONSTRAINT `fk_admin_access_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
