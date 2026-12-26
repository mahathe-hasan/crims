-- ============================================================
-- CRIMS Pro: Teacher Portal & CI MAM Access System
-- Safe, Additive SQL Migration (Zero changes to existing tables/data)
-- ============================================================

CREATE TABLE IF NOT EXISTS `teachers` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `designation` VARCHAR(100) DEFAULT NULL,
    `employee_id` VARCHAR(50) DEFAULT NULL,
    `mobile` VARCHAR(30) DEFAULT NULL,
    `email` VARCHAR(120) DEFAULT NULL,
    `username` VARCHAR(60) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `photo` VARCHAR(255) DEFAULT NULL,
    `access_type` ENUM('single','multiple','all','ci_mam') NOT NULL DEFAULT 'single',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_teachers_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teacher_subjects` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `teacher_id` INT(11) NOT NULL,
    `subject_id` INT(11) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_teacher_subject` (`teacher_id`, `subject_id`),
    KEY `idx_teacher_subjects_teacher` (`teacher_id`),
    KEY `idx_teacher_subjects_subject` (`subject_id`),
    CONSTRAINT `fk_teacher_subjects_teacher`
        FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_teacher_subjects_subject`
        FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
