-- Sample Data for Testing

USE exam_management_system;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin', 'admin@college.edu.in', 'admin'),
('examcell', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Exam Cell User', 'examcell@college.edu.in', 'exam_cell'),
('faculty1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Rajesh Kumar', 'rajesh.kumar@college.edu.in', 'faculty');

-- Insert sample students
INSERT INTO students (roll_no, name, branch, semester, section) VALUES
('235UCS006', 'Rahul Sharma', 'CSE', 5, 'A'),
('235UCS007', 'Priya Patel', 'CSE', 5, 'A'),
('235UCS008', 'Amit Kumar', 'CSE', 5, 'A'),
('235UCS009', 'Sneha Reddy', 'CSE', 5, 'A'),
('235UCS010', 'Vikram Singh', 'CSE', 5, 'A'),
('235UECE001', 'Anjali Gupta', 'ECE', 5, 'A'),
('235UECE002', 'Arjun Mehta', 'ECE', 5, 'A'),
('235UECE003', 'Kavya Iyer', 'ECE', 5, 'A'),
('235UEEE001', 'Rohan Desai', 'EEE', 5, 'A'),
('235UEEE002', 'Pooja Nair', 'EEE', 5, 'A'),
('235UMECH001', 'Karthik Rao', 'MECH', 5, 'A'),
('235UMECH002', 'Divya Menon', 'MECH', 5, 'A'),
('235UCIVIL001', 'Aditya Joshi', 'CIVIL', 5, 'A'),
('235UCIVIL002', 'Neha Verma', 'CIVIL', 5, 'A'),
('235UIT001', 'Sanjay Pillai', 'IT', 5, 'A'),
('235UIT002', 'Ritu Kapoor', 'IT', 5, 'A');

-- Insert sample faculty
INSERT INTO faculty (name, department, designation, email, phone, available) VALUES
('Dr. Rajesh Kumar', 'Computer Science', 'Professor', 'rajesh.kumar@college.edu.in', '9876543210', TRUE),
('Dr. Priya Sharma', 'Electronics', 'Associate Professor', 'priya.sharma@college.edu.in', '9876543211', TRUE),
('Dr. Suresh Patel', 'Electrical', 'Assistant Professor', 'suresh.patel@college.edu.in', '9876543212', TRUE),
('Dr. Lakshmi Reddy', 'Mechanical', 'Professor', 'lakshmi.reddy@college.edu.in', '9876543213', TRUE),
('Dr. Arun Singh', 'Civil', 'Associate Professor', 'arun.singh@college.edu.in', '9876543214', TRUE),
('Dr. Meera Iyer', 'Computer Science', 'Assistant Professor', 'meera.iyer@college.edu.in', '9876543215', TRUE),
('Dr. Vijay Desai', 'Electronics', 'Lecturer', 'vijay.desai@college.edu.in', '9876543216', TRUE),
('Dr. Kavita Nair', 'Information Technology', 'Associate Professor', 'kavita.nair@college.edu.in', '9876543217', TRUE);

-- Insert sample rooms
INSERT INTO rooms (room_no, building, capacity) VALUES
('IP101', 'Main Block', 30),
('IP102', 'Main Block', 30),
('IP103', 'Main Block', 25),
('IP104', 'Main Block', 35),
('IP201', 'Science Block', 35),
('IP202', 'Science Block', 35),
('IP203', 'Science Block', 40),
('IP301', 'Engineering Block', 40),
('IP302', 'Engineering Block', 30),
('IP303', 'Engineering Block', 35);

-- Insert sample exams
INSERT INTO exams (exam_name, date, session, branch, semester) VALUES
('Data Structures Mid-Sem', '2026-03-15', 'Morning', 'CSE', 5),
('Digital Electronics Final', '2026-03-16', 'Afternoon', 'ECE', 5),
('Power Systems Mid-Sem', '2026-03-17', 'Morning', 'EEE', 5);
