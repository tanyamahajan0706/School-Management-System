# EduCore School Management System (PHP + PDO + MySQL InnoDB)

A complete, 3NF-normalized, ACID-compliant School Management System built for XAMPP (PHP 8.1+, MariaDB / MySQL InnoDB).

## Database Upgrade (Non-Destructive)
If you have an existing `student_management` database, run `database/upgrade_migration.sql` (without dropping or deleting any existing tables or records). It adds:
- **New 3NF Tables**: `academic_sessions`, `classes`, `sections`, `teachers`, `subjects`, `class_subjects`, `fee_structures`, `exam_subjects`, `exam_marks`, `notices`, `activity_logs`
- **Non-Destructive Enhancements**: adds admission, class/section/session placement, and student portal password columns to `students`, invoice/receipt/audit columns to `fee_invoices`, `fee_payments`, `attendance`, `exams`, and `results`
- **SQL Views**: `v_student_directory`, `v_student_attendance_summary`, `v_fee_invoice_summary`, `v_exam_result_summary`, `v_class_subject_details`
- **Constraints & Indexes**: `PRIMARY KEY`, `FOREIGN KEY`, `UNIQUE`, `CHECK`, and `INDEX` definitions across all InnoDB tables

## Portal Access
Open `http://localhost/student_management/`

- **Admin Portal** (`?role=admin`):
  - Sign in with your existing admin account (e.g. `admin@example.com` / `admin123`)
- **Student Portal** (`?role=student`):
  - Sign in using Roll Number, Admission No, or Email (existing students without a portal password were initialized with `student123`, which they can change in **My Profile**)

## Key Modules
1. **Role-Based Auth**: Separate Admin and Student portals with `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, and CSRF tokens.
2. **Admin Dashboard**: Live student, teacher, class, attendance, fee collection, and pending fee KPIs plus activity logs.
3. **Students & Teachers**: Full CRUD, search, multi-filters, admission details, dynamic Class -> Section selection, and 360-degree profile views.
4. **Academics**: Academic sessions, classes & sections, student placement, subject catalog, class-subject-teacher mapping, and courses.
5. **Attendance**: Bulk daily marking (`Present`, `Absent`, `Leave`) in a transaction + student-wise percentage and date-wise register.
6. **Fee Management (ACID)**: Fee structures, single & bulk class invoices, full/partial payments using `SET TRANSACTION ISOLATION LEVEL REPEATABLE READ` + `SELECT ... FOR UPDATE` + `COMMIT` / `ROLLBACK` (including a live Rollback Demo), and printable receipts.
7. **Examinations & Results**: Exam setup, subject configuration, subject-wise marks entry, auto-calculated total, percentage, grade, pass/fail status, and printable report cards.
8. **Reports, Notices & DBMS Inspector**: CSV exportable reports, notices & announcements, and an interactive **DBMS & ACID Inspector** (`/admin/reports/dbms_demo.php`).
