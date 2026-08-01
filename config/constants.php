<?php
// User roles
define('ROLE_ADMIN', 'admin');
define('ROLE_EXAM_CELL', 'exam_cell');
define('ROLE_FACULTY', 'faculty');

// Attendance status
define('STATUS_PRESENT', 'Present');
define('STATUS_ABSENT', 'Absent');

// Replacement status
define('REPLACEMENT_PENDING', 'Pending');
define('REPLACEMENT_APPROVED', 'Approved');
define('REPLACEMENT_REJECTED', 'Rejected');

// Exam sessions
define('SESSION_MORNING', 'Morning');
define('SESSION_AFTERNOON', 'Afternoon');
define('SESSION_EVENING', 'Evening');

// Designations
$DESIGNATIONS = [
    'Professor',
    'Associate Professor',
    'Assistant Professor',
    'Lecturer'
];

// Branches
$BRANCHES = [
    'CSE' => 'Computer Science Engineering',
    'ECE' => 'Electronics and Communication Engineering',
    'EEE' => 'Electrical and Electronics Engineering',
    'MECH' => 'Mechanical Engineering',
    'CIVIL' => 'Civil Engineering',
    'IT' => 'Information Technology'
];

// Semesters
$SEMESTERS = [1, 2, 3, 4, 5, 6, 7, 8];
?>
