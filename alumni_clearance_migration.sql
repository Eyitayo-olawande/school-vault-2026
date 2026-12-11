-- Alumni Certificate Clearance Tracking
-- Run once on production before uploading Alumni.php and alumni/index.php

CREATE TABLE IF NOT EXISTS `alumni_clearance` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT          NOT NULL,
    `cleared_by` INT          NULL COMMENT 'staff.id who confirmed fees settled',
    `cleared_at` DATETIME     NULL COMMENT 'when fees were confirmed as fully paid',
    `issued_by`  INT          NULL COMMENT 'staff.id who handed the certificate',
    `issued_at`  DATETIME     NULL COMMENT 'when certificate was physically collected',
    UNIQUE KEY `uk_student` (`student_id`),
    INDEX `idx_cleared_at` (`cleared_at`),
    INDEX `idx_issued_at`  (`issued_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Alumni permissions (if not already added)
INSERT IGNORE INTO `permission` (`module_id`, `name`, `prefix`, `show_view`, `show_add`, `show_edit`, `show_delete`)
VALUES
  (2, 'Manage Alumni', 'manage_alumni', 1, 1, 0, 0),
  (2, 'Alumni Events', 'alumni_events', 1, 0, 0, 0);
