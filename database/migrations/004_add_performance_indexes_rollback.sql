-- Rollback: 004_add_performance_indexes_rollback.sql
-- Description: Remove performance indexes added in migration 004
-- Requirements: 15.5

USE exam_management_system;

DROP INDEX IF EXISTS idx_seating_exam_room ON seating_allocation;
DROP INDEX IF EXISTS idx_seating_exam_student ON seating_allocation;
DROP INDEX IF EXISTS idx_seating_seat_position ON seating_allocation;
DROP INDEX IF EXISTS idx_seat_positions_room_identifier ON seat_positions;
