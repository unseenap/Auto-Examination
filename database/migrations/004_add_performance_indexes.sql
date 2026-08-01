-- Migration: 004_add_performance_indexes.sql
-- Description: Add performance indexes to seating_allocation and seat_positions tables
-- Requirements: 15.5

USE exam_management_system;

-- Composite index on (exam_id, room_id) for seating_allocation
-- Optimizes queries filtering by exam and room (e.g., seat map display, capacity queries)
CREATE INDEX IF NOT EXISTS idx_seating_exam_room
    ON seating_allocation (exam_id, room_id);

-- Composite index on (exam_id, student_id) for seating_allocation
-- Optimizes queries checking if a student is already allocated to an exam
CREATE INDEX IF NOT EXISTS idx_seating_exam_student
    ON seating_allocation (exam_id, student_id);

-- Index on seat_position_id for seating_allocation
-- Optimizes joins between seating_allocation and seat_positions
CREATE INDEX IF NOT EXISTS idx_seating_seat_position
    ON seating_allocation (seat_position_id);

-- Composite index on (room_id, seat_identifier) for seat_positions
-- Optimizes lookups for a specific seat within a room
CREATE INDEX IF NOT EXISTS idx_seat_positions_room_identifier
    ON seat_positions (room_id, seat_identifier);
