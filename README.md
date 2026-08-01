# Auto Examination

<div align="center">

**A complete examination operations platform for colleges and universities.**

Plan exams, generate visual seating arrangements, distribute invigilation duties,
record attendance, manage replacements, and export reports from one application.

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=flat-square&logo=javascript&logoColor=111)
![Apache](https://img.shields.io/badge/Apache-XAMPP-D22128?style=flat-square&logo=apache&logoColor=white)
![Tests](https://img.shields.io/badge/Tests-PHPUnit-3C9CD7?style=flat-square&logo=php&logoColor=white)

[Features](#features) | [How it works](#how-it-works) | [Architecture](#architecture) | [Setup](#getting-started) | [Testing](#testing)

</div>

---

## Overview

Auto Examination is a framework-free PHP and MySQL application that brings the
day-to-day examination workflow into a single role-based system. Its central
feature is a visual seat-allocation engine: rooms can be modelled as grids,
students can be assigned automatically, and staff can move or swap seats while
preserving an audit trail.

The application supports three audiences:

| Role | Primary capabilities |
|---|---|
| **Administrator** | Manage users and settings, with full access to every module |
| **Exam Cell** | Schedule exams, configure rooms, allocate seats and invigilators, record attendance, and generate reports |
| **Faculty** | View assigned duties and request replacements |

## Features

### Visual seat allocation

- Configure each room as a custom rows x columns grid
- Generate seat labels such as `A1`, `A2`, ..., `Z9`, `AA1`, ...
- Allocate filtered students in roll-number order across available rooms
- Validate room configuration and total capacity before allocation
- Move a student to a free seat or atomically swap two occupied seats
- Track manual changes in a seat-adjustment audit log
- Display, edit, print, and summarize seating plans

### Examination operations

- Create examination schedules by date, session, branch, and semester
- Import student and faculty records from spreadsheet files
- Allocate available invigilators using duty-count-based load balancing
- Reassign duties and maintain a faculty replacement workflow
- Record present or absent status against a student's allocation
- Keep attendance associated with the student when their seat changes

### Reports and administration

- Attendance summaries and printable attendance sheets
- Faculty duty reports and duty charts
- Room-utilization reports
- User administration and role-based authorization
- CSV/Excel, PDF, and print-oriented output utilities

## How it works

```mermaid
flowchart LR
    A["Import students<br/>and faculty"] --> B["Configure rooms<br/>and seat grids"]
    B --> C["Schedule an exam"]
    C --> D{"Enough configured<br/>seats?"}
    D -- No --> B
    D -- Yes --> E["Allocate students<br/>by roll number"]
    E --> F["Review visual<br/>seat map"]
    F --> G["Move or swap seats<br/>when required"]
    G --> H["Allocate invigilators<br/>by lowest duty count"]
    H --> I["Conduct exam and<br/>mark attendance"]
    I --> J["Print or export<br/>reports"]
```

### Seat allocation lifecycle

```mermaid
stateDiagram-v2
    [*] --> Unconfigured: Room created
    Unconfigured --> Ready: Layout configured
    Ready --> Allocated: Automatic allocation
    Allocated --> Adjusted: Move or swap
    Adjusted --> Adjusted: Further adjustment
    Allocated --> Attendance: Mark attendance
    Adjusted --> Attendance: Mark attendance
    Attendance --> Reported: Generate reports
    Reported --> [*]
```

## Architecture

The project uses a lightweight, MVC-inspired organization without a PHP
framework. Pages are rendered on the server, while JavaScript calls JSON API
endpoints for interactive operations.

```mermaid
flowchart TB
    Browser["Browser<br/>HTML · CSS · JavaScript"]

    subgraph Application["PHP application"]
        Pages["Feature pages<br/>modules/ · admin/ · auth/"]
        API["JSON endpoints<br/>api/"]
        Domain["Domain services and models<br/>classes/"]
        Shared["Shared UI and utilities<br/>includes/ · utils/"]
        Config["Configuration<br/>config/"]
    end

    DB[("MySQL<br/>exam_management_system")]
    Files[("Uploads and exports")]

    Browser --> Pages
    Browser --> API
    Pages --> Domain
    API --> Domain
    Pages --> Shared
    Domain --> Config
    Domain --> DB
    Shared --> Files
```

### Repository map

```text
Auto-Examination/
├── admin/                 Administration dashboard and user management
├── api/                   Authenticated JSON endpoints grouped by feature
├── assets/
│   ├── css/               Responsive styles and module-specific themes
│   └── js/                Validation, AJAX, seating, reports, and UI behavior
├── auth/                  Login, logout, and authentication checks
├── classes/               Database layer, models, allocators, and renderers
├── config/                Application constants and local DB configuration
├── database/
│   ├── migrations/        Incremental schema changes
│   ├── schema.sql         Complete database schema
│   └── *_sample.csv       Sample import data
├── includes/              Navbar, sidebar, session, header, and footer partials
├── modules/               Server-rendered feature pages
├── tests/                 Unit, property, integration, and performance tests
├── uploads/               Runtime imports (contents ignored by Git)
├── exports/               Generated output (contents ignored by Git)
└── utils/                 Email, spreadsheet, PDF, and general helpers
```

### Core classes

| Class | Responsibility |
|---|---|
| `SeatAllocationEngine` | Automatic allocation, direct placement, swapping, clearing, and availability |
| `RoomLayoutManager` | Room-grid configuration and generation of individual seat positions |
| `ManualAdjustmentHandler` | Transactional seat moves/swaps and adjustment history |
| `SeatMapRenderer` | Visual rendering of room seating layouts |
| `InvigilationAllocator` | Fair faculty-to-room allocation based on duty count |
| `Attendance` | Attendance generation, recording, and retrieval |
| `Database` | Shared MySQLi prepared-statement data-access layer |

## Data model

```mermaid
erDiagram
    USERS ||--o{ SEATING_ALLOCATION : creates
    STUDENTS ||--o{ SEATING_ALLOCATION : receives
    EXAMS ||--o{ SEATING_ALLOCATION : contains
    ROOMS ||--o{ SEAT_POSITIONS : defines
    ROOMS ||--o{ SEATING_ALLOCATION : hosts
    SEAT_POSITIONS ||--o{ SEATING_ALLOCATION : assigned_as
    SEATING_ALLOCATION ||--o| ATTENDANCE : records
    SEATING_ALLOCATION ||--o{ SEAT_ADJUSTMENT_LOG : audits
    EXAMS ||--o{ INVIGILATION_ALLOCATION : requires
    FACULTY ||--o{ INVIGILATION_ALLOCATION : performs
    ROOMS ||--o{ INVIGILATION_ALLOCATION : supervised_in
    INVIGILATION_ALLOCATION ||--o{ REPLACEMENT_LOG : may_request

    USERS {
        int id PK
        string username UK
        string password
        enum role
    }
    STUDENTS {
        int student_id PK
        string roll_no UK
        string branch
        int semester
    }
    EXAMS {
        int exam_id PK
        date date
        enum session
        string branch
        int semester
    }
    ROOMS {
        int room_id PK
        string room_no UK
        int capacity
        boolean layout_configured
    }
    SEAT_POSITIONS {
        int seat_position_id PK
        string seat_identifier
        string row_label
        int column_number
    }
    SEATING_ALLOCATION {
        int allocation_id PK
        int exam_id FK
        int student_id FK
        int room_id FK
        int seat_position_id FK
        enum allocation_type
    }
    ATTENDANCE {
        int attendance_id PK
        int allocation_id FK
        enum status
    }
```

## Technology stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.0+ and MySQLi |
| Database | MySQL 8.0+ or compatible MariaDB |
| Frontend | HTML5, CSS3, vanilla JavaScript |
| Web server | Apache with `mod_rewrite` |
| Testing | PHPUnit 9-compatible test suite |
| Local environment | XAMPP recommended on Windows |

## Getting started

### Prerequisites

- PHP 8.0 or newer with the `mysqli` extension
- MySQL 8.0+ or a compatible MariaDB release
- Apache (XAMPP is the simplest Windows setup)
- Git

### 1. Place the project in the web root

Clone directly into XAMPP's `htdocs` directory, or copy this repository there:

```powershell
cd C:\xampp\htdocs
git clone <repository-url> Auto-Examination
cd Auto-Examination
```

### 2. Create the database

Start Apache and MySQL, then import `database/schema.sql` through phpMyAdmin.
Alternatively, from a terminal with the MySQL client available:

```bash
mysql -u root -p < database/schema.sql
```

The script creates and selects a database named `exam_management_system`.

### 3. Add the local database configuration

`config/database.php` is intentionally ignored by Git. Create it locally:

```php
<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'exam_management_system');

function getDBConnection(): mysqli
{
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($connection->connect_error) {
        throw new RuntimeException('Database connection failed.');
    }

    $connection->set_charset('utf8mb4');
    return $connection;
}
```

> Never commit real database credentials. For production, disable PHP error
> display and keep detailed failures in server logs.

### 4. Seed or import data

Use `database/seed.php` or import the sample files through the application's
upload screens:

- `database/students_sample.csv`
- `database/faculty_sample.csv`

Review the seed script before running it and change any generated/default
credentials immediately.

### 5. Open the application

Visit:

```text
http://localhost/Auto-Examination/
```

The root controller sends unauthenticated users to the login page and directs
authenticated users to the appropriate dashboard for their role.

## API overview

All API routes require an authenticated session. Authorization varies by route.

| Method | Endpoint | Purpose |
|---|---|---|
| `POST` | `/api/rooms/configure-layout.php` | Create or replace a room's seat grid |
| `POST` | `/api/seating/allocate.php` | Generate allocations for an exam |
| `GET` | `/api/seating/get-allocation.php` | Retrieve an exam's seating data |
| `GET` | `/api/seating/available-seats.php` | List vacant seats in a room |
| `POST` | `/api/seating/move-seat.php` | Move an allocation to a vacant seat |
| `POST` | `/api/seating/swap-seats.php` | Swap two student allocations |
| `POST` | `/api/invigilation/allocate.php` | Allocate faculty to occupied rooms |
| `POST` | `/api/attendance/mark.php` | Record or update attendance |
| `POST` | `/api/replacement/request.php` | Request an invigilation replacement |

Responses are JSON. Consult the endpoint source for required request fields and
role restrictions.

## Testing

The `tests/` directory contains unit, property, integration, concurrency,
security, compatibility, and performance coverage for the seating workflow.

If `phpunit.phar` is available in the project root:

```bash
php phpunit.phar --testdox tests
```

If PHPUnit is installed through Composer:

```bash
vendor/bin/phpunit --testdox tests
```

Some tests use a stub database layer; integration tests may require a configured
MySQL instance. Run the suite before submitting changes.

## Security notes

- Passwords are checked with PHP's `password_verify()`.
- The shared database layer uses prepared statements for parameter values.
- Pages and endpoints use centralized session and role checks.
- Upload and export directories exclude runtime content from Git.
- Production deployments should use HTTPS, disable `display_errors`, restrict
  database privileges, validate uploaded content, and add CSRF protection to
  every state-changing request.

## Contributing

1. Create a focused feature branch.
2. Keep changes consistent with the existing framework-free PHP structure.
3. Add or update tests for behavior changes.
4. Run the PHPUnit suite and manually verify affected pages.
5. Open a pull request explaining the problem, solution, and verification.

## Project status

The repository contains a broad working implementation and an extensive test
suite, but deployment configuration remains environment-specific. Before using
it in production, complete a security review, configure secrets outside the web
root, and test the complete workflow with a production-like database.

---

<div align="center">

Built to make examination days calmer, clearer, and easier to audit.

</div>
