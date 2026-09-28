-- Add leave_type to enroll to distinguish graduates from mid-stream leavers
-- Run once on production before uploading updated files.

ALTER TABLE `enroll`
    ADD COLUMN `leave_type` ENUM('left', 'graduated') NULL DEFAULT NULL
    AFTER `is_alumni`;

-- Safe to verify:
-- SELECT id, student_id, is_alumni, leave_type FROM enroll WHERE is_alumni = 1 LIMIT 20;
-- All existing is_alumni=1 rows will have leave_type=NULL (unknown, set before this feature).
-- You can backfill them manually if needed via:
-- UPDATE enroll SET leave_type = 'graduated' WHERE is_alumni = 1; -- if all prior leavers were Year 12 graduates
