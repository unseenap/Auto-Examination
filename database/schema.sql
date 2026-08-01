-- Database Schema for Exam Management System
-- Includes visual seat allocation tables (migration 001)

CREATE DATABASE IF NOT EXISTS exam_management_system;
USE exam_management_system;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'exam_cell', 'faculty') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students Table
CREATE TABLE IF NOT EXISTS students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    roll_no VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    branch VARCHAR(50) NOT NULL,
    semester INT NOT NULL,
    section VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Faculty Table
CREATE TABLE IF NOT EXISTS faculty (
    faculty_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department VARCHAR(100) NOT NULL,
    designation VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    available BOOLEAN DEFAULT TRUE,
    total_duties INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Rooms Table (with seat layout columns)
CREATE TABLE IF NOT EXISTS rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_no VARCHAR(50) UNIQUE NOT NULL,
    building VARCHAR(100),
    capacity INT NOT NULL,
    room_rows    INT NULL,
    room_columns INT NULL,
    layout_configured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
);

-- Exams Table
CREATE TABLE IF NOT EXISTS exams (
    exam_id INT AUTO_INCREMENT PRIMARY KEY,
    exam_name VARCHAR(200) NOT NULL,
    date DATE NOT NULL,
    session ENUM('Morning', 'Afternoon', 'Evening') NOT NULL,
    branch VARCHAR(50),
    semester INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seat Positions Table
CREATE TABLE IF NOT EXISTS seat_positions (
    seat_position_id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    seat_identifier VARCHAR(10) NOT NULL,
    row_label VARCHAR(5) NOT NULL,
    column_number INT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE,
    UNIQUE KEY unique_seat (room_id, seat_identifier),
    INDEX idx_room_seat (room_id, seat_identifier),
    INDEX idx_room_row_col (room_id, row_label, column_number)
);

-- Seating Allocation Table (with seat-level columns)
CREATE TABLE IF NOT EXISTS seating_allocation (
    allocation_id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    room_id INT NOT NULL,
    seat_position_id INT NULL,
    seat_identifier VARCHAR(10) NULL,
    allocation_type ENUM('auto','manual') NOT NULL DEFAULT 'auto',
    allocated_by INT NULL,
    allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(exam_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE,
    FOREIGN KEY (seat_position_id) REFERENCES seat_positions(seat_position_id) ON DELETE SET NULL,
    UNIQUE KEY unique_allocation (exam_id, student_id),
    INDEX idx_seating_exam_room (exam_id, room_id),
    INDEX idx_seating_exam_student (exam_id, student_id),
    INDEX idx_seating_seat_position (seat_position_id)
);

-- Seat Adjustment Log Table
CREATE TABLE IF NOT EXISTS seat_adjustment_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    allocation_id INT NOT NULL,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    old_room_id INT NULL,
    new_room_id INT NULL,
    old_seat_position VARCHAR(10) NULL,
    new_seat_position VARCHAR(10) NULL,
    adjusted_by INT NULL,
    reason TEXT NULL,
    adjustment_type ENUM('move','swap','reassign') NOT NULL DEFAULT 'move',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_log_allocation (allocation_id),
    INDEX idx_log_exam (exam_id),
    INDEX idx_log_student (exam_id, student_id)
);

-- Invigilation Allocation Table
CREATE TABLE IF NOT EXISTS invigilation_allocation (
    duty_id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    faculty_id INT NOT NULL,
    room_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(exam_id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE,
    UNIQUE KEY unique_duty (exam_id, room_id)
);

-- Attendance Table
CREATE TABLE IF NOT EXISTS attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    allocation_id INT NOT NULL,
    status ENUM('Present', 'Absent') NOT NULL,
    marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (allocation_id) REFERENCES seating_allocation(allocation_id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (allocation_id)
);

-- Replacement Log Table
CREATE TABLE IF NOT EXISTS replacement_log (
    replacement_id INT AUTO_INCREMENT PRIMARY KEY,
    duty_id INT NOT NULL,
    original_faculty_id INT NOT NULL,
    replacement_faculty_id INT,
    reason TEXT,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    rejection_reason TEXT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL,
    FOREIGN KEY (duty_id) REFERENCES invigilation_allocation(duty_id) ON DELETE CASCADE,
    FOREIGN KEY (original_faculty_id) REFERENCES faculty(faculty_id) ON DELETE CASCADE,
    FOREIGN KEY (replacement_faculty_id) REFERENCES faculty(faculty_id) ON DELETE SET NULL
);

-- Indexes
CREATE INDEX idx_student_branch ON students(branch);
CREATE INDEX idx_student_semester ON students(semester);
CREATE INDEX idx_exam_date ON exams(date);
CREATE INDEX idx_seating_exam ON seating_allocation(exam_id);
CREATE INDEX idx_invigilation_exam ON invigilation_allocation(exam_id);
CREATE INDEX idx_replacement_status ON replacement_log(status);
