<?php
/**
 * Database Seeding Script
 * Generates proper password hashes and seeds the database with sample data
 */

require_once __DIR__ . '/../config/database.php';

// Default passwords for users
$defaultPasswords = [
    'admin' => 'admin123',
    'examcell' => 'examcell123',
    'faculty1' => 'faculty123'
];

echo "=== Database Seeding Script ===\n\n";

try {
    $conn = getDBConnection();
    
    // Start transaction
    $conn->begin_transaction();
    
    echo "Connected to database successfully.\n\n";
    
    // Clear existing data
    echo "Clearing existing data...\n";
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    $conn->query("TRUNCATE TABLE attendance");
    $conn->query("TRUNCATE TABLE invigilation_assignments");
    $conn->query("TRUNCATE TABLE seating_arrangements");
    $conn->query("TRUNCATE TABLE replacement_requests");
    $conn->query("TRUNCATE TABLE exams");
    $conn->query("TRUNCATE TABLE students");
    $conn->query("TRUNCATE TABLE faculty");
    $conn->query("TRUNCATE TABLE rooms");
    $conn->query("TRUNCATE TABLE users");
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    echo "Existing data cleared.\n\n";
    
    // Insert users with properly hashed passwords
    echo "Inserting users...\n";
    $stmt = $conn->prepare("INSERT INTO users (username, password, name, email, role) VALUES (?, ?, ?, ?, ?)");
    
    $users = [
        ['admin', 'admin123', 'System Admin', 'admin@college.edu.in', 'admin'],
        ['examcell', 'examcell123', 'Exam Cell User', 'examcell@college.edu.in', 'exam_cell'],
        ['faculty1', 'faculty123', 'Dr. Rajesh Kumar', 'rajesh.kumar@college.edu.in', 'faculty']
    ];
    
    foreach ($users as $user) {
        $hashedPassword = password_hash($user[1], PASSWORD_DEFAULT);
        $stmt->bind_param("sssss", $user[0], $hashedPassword, $user[2], $user[3], $user[4]);
        $stmt->execute();
        echo "  - Created user: {$user[0]} (password: {$user[1]})\n";
    }
    $stmt->close();
    echo "Users inserted successfully.\n\n";
    
    // Insert students
    echo "Inserting students...\n";
    $students = [
        ['235UCS006', 'Rahul Sharma', 'CSE', 5, 'A'],
        ['235UCS007', 'Priya Patel', 'CSE', 5, 'A'],
        ['235UCS008', 'Amit Kumar', 'CSE', 5, 'A'],
        ['235UCS009', 'Sneha Reddy', 'CSE', 5, 'A'],
        ['235UCS010', 'Vikram Singh', 'CSE', 5, 'A'],
        ['235UECE001', 'Anjali Gupta', 'ECE', 5, 'A'],
        ['235UECE002', 'Arjun Mehta', 'ECE', 5, 'A'],
        ['235UECE003', 'Kavya Iyer', 'ECE', 5, 'A'],
        ['235UEEE001', 'Rohan Desai', 'EEE', 5, 'A'],
        ['235UEEE002', 'Pooja Nair', 'EEE', 5, 'A'],
        ['235UMECH001', 'Karthik Rao', 'MECH', 5, 'A'],
        ['235UMECH002', 'Divya Menon', 'MECH', 5, 'A'],
        ['235UCIVIL001', 'Aditya Joshi', 'CIVIL', 5, 'A'],
        ['235UCIVIL002', 'Neha Verma', 'CIVIL', 5, 'A'],
        ['235UIT001', 'Sanjay Pillai', 'IT', 5, 'A'],
        ['235UIT002', 'Ritu Kapoor', 'IT', 5, 'A']
    ];
    
    $stmt = $conn->prepare("INSERT INTO students (roll_no, name, branch, semester, section) VALUES (?, ?, ?, ?, ?)");
    foreach ($students as $student) {
        $stmt->bind_param("sssis", $student[0], $student[1], $student[2], $student[3], $student[4]);
        $stmt->execute();
    }
    $stmt->close();
    echo "Inserted " . count($students) . " students.\n\n";
    
    // Insert faculty
    echo "Inserting faculty...\n";
    $faculty = [
        ['Dr. Rajesh Kumar', 'Computer Science', 'Professor', 'rajesh.kumar@college.edu.in', '9876543210', 1],
        ['Dr. Priya Sharma', 'Electronics', 'Associate Professor', 'priya.sharma@college.edu.in', '9876543211', 1],
        ['Dr. Suresh Patel', 'Electrical', 'Assistant Professor', 'suresh.patel@college.edu.in', '9876543212', 1],
        ['Dr. Lakshmi Reddy', 'Mechanical', 'Professor', 'lakshmi.reddy@college.edu.in', '9876543213', 1],
        ['Dr. Arun Singh', 'Civil', 'Associate Professor', 'arun.singh@college.edu.in', '9876543214', 1],
        ['Dr. Meera Iyer', 'Computer Science', 'Assistant Professor', 'meera.iyer@college.edu.in', '9876543215', 1],
        ['Dr. Vijay Desai', 'Electronics', 'Lecturer', 'vijay.desai@college.edu.in', '9876543216', 1],
        ['Dr. Kavita Nair', 'Information Technology', 'Associate Professor', 'kavita.nair@college.edu.in', '9876543217', 1]
    ];
    
    $stmt = $conn->prepare("INSERT INTO faculty (name, department, designation, email, phone, available) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($faculty as $fac) {
        $stmt->bind_param("sssssi", $fac[0], $fac[1], $fac[2], $fac[3], $fac[4], $fac[5]);
        $stmt->execute();
    }
    $stmt->close();
    echo "Inserted " . count($faculty) . " faculty members.\n\n";
    
    // Insert rooms
    echo "Inserting rooms...\n";
    $rooms = [
        ['IP101', 'Main Block', 30],
        ['IP102', 'Main Block', 30],
        ['IP103', 'Main Block', 25],
        ['IP104', 'Main Block', 35],
        ['IP201', 'Science Block', 35],
        ['IP202', 'Science Block', 35],
        ['IP203', 'Science Block', 40],
        ['IP301', 'Engineering Block', 40],
        ['IP302', 'Engineering Block', 30],
        ['IP303', 'Engineering Block', 35]
    ];
    
    $stmt = $conn->prepare("INSERT INTO rooms (room_no, building, capacity) VALUES (?, ?, ?)");
    foreach ($rooms as $room) {
        $stmt->bind_param("ssi", $room[0], $room[1], $room[2]);
        $stmt->execute();
    }
    $stmt->close();
    echo "Inserted " . count($rooms) . " rooms.\n\n";
    
    // Insert exams
    echo "Inserting exams...\n";
    $exams = [
        ['Data Structures Mid-Sem', '2026-03-15', 'Morning', 'CSE', 5],
        ['Digital Electronics Final', '2026-03-16', 'Afternoon', 'ECE', 5],
        ['Power Systems Mid-Sem', '2026-03-17', 'Morning', 'EEE', 5]
    ];
    
    $stmt = $conn->prepare("INSERT INTO exams (exam_name, date, session, branch, semester) VALUES (?, ?, ?, ?, ?)");
    foreach ($exams as $exam) {
        $stmt->bind_param("ssssi", $exam[0], $exam[1], $exam[2], $exam[3], $exam[4]);
        $stmt->execute();
    }
    $stmt->close();
    echo "Inserted " . count($exams) . " exams.\n\n";
    
    // Commit transaction
    $conn->commit();
    
    echo "=== Database seeded successfully! ===\n\n";
    echo "Login credentials:\n";
    echo "  Admin:     username: admin     password: admin123\n";
    echo "  Exam Cell: username: examcell  password: examcell123\n";
    echo "  Faculty:   username: faculty1  password: faculty123\n";
    
    closeDBConnection($conn);
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
        closeDBConnection($conn);
    }
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
