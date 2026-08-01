-- Migration: 001_visual_seat_allocation.sql
-- Compatible with MySQL 5.7+
-- Run against your existing exam_management_system database

USE exam_management_system;

-- ─────────────────────────────────────────────────────────────────────────────
-- 1. Add new columns to rooms table
-- ─────────────────────────────────────────────────────────────────────────────
ALTER TABLE rooms
    ADD COLUMN room_rows         INT NULL                       AFTER capacity,
    ADD COLUMN room_columns      INT NULL                       AFTER room_rows,
    ADD COLUMN layout_configured TINYINT(1) NOT NULL DEFAULT 0  AFTER room_columns,
    ADD COLUMN updated_at        TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- ─────────────────────────────────────────────────────────────────────────────
-- 2. Create seat_positions table
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS seat_positions (
    seat_position_id INT AUTO_INCREMENT PRIMARY KEY,
    room_id          INT NOT NULL,
    seat_identifier  VARCHAR(10) NOT NULL,
    row_label        VARCHAR(5)  NOT NULL,
    column_number    INT NOT NULL,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE,
    UNIQUE KEY unique_seat (room_id, seat_identifier),
    INDEX idx_room_row_col (room_id, row_label, column_number)
);

-- ─────────────────────────────────────────────────────────────────────────────
-- 3. Add new columns to seating_allocation table
-- ─────────────────────────────────────────────────────────────────────────────
ALTER TABLE seating_allocation
    ADD COLUMN seat_position_id INT NULL          AFTER room_id,
    ADD COLUMN seat_identifier  VARCHAR(10) NULL  AFTER seat_position_id,
    ADD COLUMN allocation_type  ENUM('auto','manual') NOT NULL DEFAULT 'auto' AFTER seat_identifier,
    ADD COLUMN allocated_by     INT NULL          AFTER allocation_type,
    ADD COLUMN allocated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER allocated_by,
    ADD CONSTRAINT fk_seat_position
        FOREIGN KEY (seat_position_id) REFERENCES seat_positions(seat_position_id) ON DELETE SET NULL;

-- ─────────────────────────────────────────────────────────────────────────────
-- 4. Create seat_adjustment_log table
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS seat_adjustment_log (
    log_id           INT AUTO_INCREMENT PRIMARY KEY,
    allocation_id    INT NOT NULL,
    exam_id          INT NOT NULL,
    student_id       INT NOT NULL,
    old_room_id      INT NULL,
    new_room_id      INT NULL,
    old_seat_position VARCHAR(10) NULL,
    new_seat_position VARCHAR(10) NULL,
    adjusted_by      INT NULL,
    reason           TEXT NULL,
    adjustment_type  ENUM('move','swap','reassign') NOT NULL DEFAULT 'move',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_log_allocation (allocation_id),
    INDEX idx_log_exam       (exam_id),
    INDEX idx_log_student    (exam_id, student_id)
);

-- ─────────────────────────────────────────────────────────────────────────────
-- 5. Performance indexes on seating_allocation
-- ─────────────────────────────────────────────────────────────────────────────
ALTER TABLE seating_allocation
    ADD INDEX idx_seating_exam_room     (exam_id, room_id),
    ADD INDEX idx_seating_exam_student  (exam_id, student_id),
    ADD INDEX idx_seating_seat_position (seat_position_id);
