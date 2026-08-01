<div align="center">

# 🎓 Exam Management System

### A comprehensive web-based platform for managing university examinations, seat allocations, invigilation duties, and attendance — all in one place.

[![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![PRs Welcome](https://img.shields.io/badge/PRs-Welcome-brightgreen?style=for-the-badge)](CONTRIBUTING.md)

</div>

---

## 📋 Table of Contents

- [Overview](#-overview)
- [Features](#-features)
- [Tech Stack](#-tech-stack)
- [Project Structure](#-project-structure)
- [Getting Started](#-getting-started)
- [Database Setup](#-database-setup)
- [User Roles](#-user-roles)
- [Screenshots](#-screenshots)
- [API Reference](#-api-reference)
- [Testing](#-testing)
- [Contributing](#-contributing)

---

## 🌟 Overview

The **Exam Management System** is a full-featured web application built for universities and colleges to streamline the entire examination process. From scheduling exams and allocating seats to managing invigilators and tracking attendance — everything is handled through a clean, modern interface.

> Built with PHP, MySQL, and vanilla JavaScript. No heavy frameworks — just clean, maintainable code.

---

## ✨ Features

### 🏫 Master Data Management
- **Students** — Add, edit, delete, and bulk import students via CSV
- **Faculty** — Manage faculty profiles with department and designation
- **Rooms** — Configure exam rooms with building info and seating capacity

### 📝 Exam Management
- Create and schedule exams with date, session, branch, and semester filters
- View upcoming exams on the admin dashboard
- Full exam lifecycle management from creation to results

### 🪑 Visual Seat Allocation *(Flagship Feature)*
- Configure room layouts with custom **rows × columns** grid
- **Visual seat map** — every seat displayed as a colored square block
- Automatic allocation of students to seats in roll number order
- **Manual adjustments** — move or swap individual seats with drag support
- Seat identifiers follow the pattern `A1, A2 ... Z9, AA1 ...`
- Bulk layout configuration for multiple rooms at once
- Legacy allocation detection and migration utilities
- Real-time seat availability display

### 👨‍🏫 Invigilation Management
- Auto-allocate invigilators to rooms based on fair duty distribution
- Faculty with fewer duties get priority (load balancing)
- Edit and reassign invigilators manually
- Print duty charts for each exam

### ✅ Attendance Tracking
- Mark attendance room-by-room with Present/Absent toggle
- Attendance sheets include seat identifiers
- Seat change synchronization — attendance follows the student, not the seat
- Summary reports with present/absent counts per room

### 🔄 Replacement System
- Faculty can request duty replacements
- Admin/Exam Cell approves or rejects requests
- Full replacement log with audit trail

### 📊 Reports & Analytics
- Attendance summary reports
- Faculty duty reports
- Room utilization reports
- Printable duty charts and seating plans

### 🔐 Security & Access Control
- Role-based access control (Admin, Exam Cell, Faculty)
- Input validation and sanitization on all endpoints
- SQL injection prevention via prepared statements
- XSS protection with HTML escaping
- Optimistic locking for concurrent seat adjustments

---

## 🛠 Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.0+ |
| Database | MySQL 8.0+ / MariaDB 10.4+ |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Fonts | Inter (Google Fonts) |
| Server | Apache (XAMPP recommended) |
| Testing | PHPUnit 9.x |

---

## 📁 Project Structure

```
Auto-Examination/
├── admin/                  # Admin dashboard & user management
├── api/                    # REST API endpoints (JSON)
│   ├── attendance/
│   ├── exams/
│   ├── faculty/
│   ├── invigilation/
│   ├── replacement/
│   ├── reports/
│   ├── rooms/
│   ├── seating/
│   └── students/
├── assets/
│   ├── css/                # Stylesheets (design system)
│   └── js/                 # JavaScript modules
├── auth/                   # Login / logout
├── classes/                # Core PHP classes (MVC-style models)
├── config/                 # Database & app configuration
├── database/
│   ├── schema.sql          # Full database schema
│   ├── migrations/         # Incremental migration scripts
│   ├── students_sample.csv # 50 sample Indian students
│   └── faculty_sample.csv  # 20 sample faculty members
├── includes/               # Shared partials (navbar, sidebar, footer)
├── modules/                # Feature modules
│   ├── attendance/
│   ├── exams/
│   ├── faculty/
│   ├── invigilation/
│   ├── replacement/
│   ├── reports/
│   ├── rooms/
│   ├── seating/            # Visual seat allocation
│   └── students/
└── tests/                  # PHPUnit test suite (189 tests)
```

---

## 🚀 Getting Started

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (PHP 8.0+, MySQL 8.0+, Apache)
- Git

### Installation

**1. Clone the repository**
```bash
git clone https://github.com/your-username/Auto-Examination.git
cd Auto-Examination
```

**2. Move to XAMPP web root**
```bash
# Windows
xcopy /E /I . C:\xampp\htdocs\Auto-Examination

# Or just clone directly into htdocs
```

**3. Start XAMPP**
- Start Apache and MySQL from the XAMPP Control Panel

**4. Create the database**
- Open `http://localhost/phpmyadmin`
- Create a new database named `exam_management_system`
- Import `database/schema.sql`

**5. Configure database connection**

Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // your MySQL password
define('DB_NAME', 'exam_management_system');
```

**6. Open the application**
```
http://localhost/Auto-Examination
```

**7. Login with default admin credentials**
```
Username: admin
Password: admin123
```

> ⚠️ Change the default password immediately after first login.

---

## 🗄 Database Setup

The schema includes these tables:

| Table | Description |
|-------|-------------|
| `users` | Login accounts with roles |
| `students` | Student profiles |
| `faculty` | Faculty profiles |
| `rooms` | Exam rooms with layout config |
| `seat_positions` | Individual seat positions per room |
| `exams` | Exam schedules |
| `seating_allocation` | Student-to-seat assignments |
| `seat_adjustment_log` | Audit log for seat changes |
| `invigilation_allocation` | Faculty-to-room assignments |
| `attendance` | Attendance records |
| `replacement_log` | Duty replacement requests |

### Running Migrations

If upgrading from an older version, run:
```bash
mysql -u root exam_management_system < database/migrations/001_visual_seat_allocation.sql
```

### Sample Data

Import the provided CSV files via the bulk upload feature:
- `database/students_sample.csv` — 50 students with roll numbers `235/UCS/001–050`
- `database/faculty_sample.csv` — 20 faculty members across 4 departments

---

## 👥 User Roles

| Role | Access |
|------|--------|
| **Admin** | Full access — users, settings, all modules |
| **Exam Cell** | Exams, seating, invigilation, attendance, reports |
| **Faculty** | View own duties, request replacements |

---

## 🔌 API Reference

All API endpoints return JSON and require authentication.

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/api/rooms/configure-layout` | Configure room grid layout |
| `POST` | `/api/seating/allocate` | Auto-allocate students to seats |
| `GET`  | `/api/seating/available-seats` | Get vacant seats for a room |
| `POST` | `/api/seating/move-seat` | Move a student to a different seat |
| `POST` | `/api/seating/swap-seats` | Swap two students' seats |
| `GET`  | `/api/seating/allocation-summary` | Capacity & allocation stats |
| `POST` | `/api/attendance/mark` | Mark attendance |
| `GET`  | `/api/attendance/get-attendance` | Get attendance records |

---

## 🧪 Testing

The project includes **189 PHPUnit tests** with **956 assertions** covering:

- Room layout manager (property & unit tests)
- Seat allocation engine (property & unit tests)
- Manual adjustment handler (property & unit tests)
- Seat map renderer (property & unit tests)
- Security properties (access control, input validation, XSS, SQL injection)
- Performance benchmarks (allocation < 2s, swap < 50ms)
- Concurrency & optimistic locking
- Backward compatibility (legacy allocations)
- End-to-end integration tests

**Run the test suite:**
```bash
vendor/bin/phpunit --testdox
```

---

## 🤝 Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m 'feat: add your feature'`
4. Push to the branch: `git push origin feature/your-feature`
5. Open a Pull Request

---

<div align="center">

Made academic institutions

⭐ Star this repo if you find it useful!

</div>
#   A u t o - E x a m i n a t i o n  
 