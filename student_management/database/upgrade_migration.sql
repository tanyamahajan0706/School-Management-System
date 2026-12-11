-- ============================================================================
-- School / Student Management System - Non-Destructive Database Upgrade (3NF)
-- Target Engine: InnoDB (MariaDB 10.11+ / XAMPP)
-- Safe to run on existing student_management database without data loss.
-- ============================================================================

USE student_management;

-- Ensure existing tables use InnoDB
ALTER TABLE courses ENGINE=InnoDB;
ALTER TABLE admins ENGINE=InnoDB;
ALTER TABLE students ENGINE=InnoDB;
ALTER TABLE attendance ENGINE=InnoDB;
ALTER TABLE exams ENGINE=InnoDB;
ALTER TABLE results ENGINE=InnoDB;
ALTER TABLE fee_invoices ENGINE=InnoDB;
ALTER TABLE fee_payments ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 1. Academic Sessions
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS academic_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_name VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_session_name (session_name),
    CONSTRAINT chk_session_dates CHECK (end_date > start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Classes & Sections (3NF)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    class_code VARCHAR(30) NOT NULL,
    course_id INT NULL,
    session_id INT NULL,
    capacity INT NOT NULL DEFAULT 60,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_code (class_code),
    INDEX idx_classes_course (course_id),
    INDEX idx_classes_session (session_id),
    CONSTRAINT chk_class_capacity CHECK (capacity > 0),
    CONSTRAINT fk_classes_course FOREIGN KEY (course_id) REFERENCES courses(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_classes_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    section_name VARCHAR(30) NOT NULL,
    room_number VARCHAR(30) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_section (class_id, section_name),
    CONSTRAINT fk_sections_class FOREIGN KEY (class_id) REFERENCES classes(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Teachers
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_code VARCHAR(30) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NULL,
    gender ENUM('Male','Female','Other') NULL,
    qualification VARCHAR(120) NULL,
    specialization VARCHAR(120) NULL,
    joining_date DATE NULL,
    salary DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    address TEXT NULL,
    status ENUM('Active','On Leave','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_teacher_emp_code (employee_code),
    UNIQUE KEY uq_teacher_email (email),
    INDEX idx_teachers_name (first_name, last_name),
    INDEX idx_teachers_status (status),
    CONSTRAINT chk_teacher_salary CHECK (salary >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Subjects & Class-Subject Assignments (3NF)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(30) NOT NULL,
    subject_name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_subject_code (subject_code),
    INDEX idx_subject_name (subject_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS class_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    teacher_id INT NULL,
    session_id INT NULL,
    max_marks DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    pass_marks DECIMAL(6,2) NOT NULL DEFAULT 35.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_subject_session (class_id, subject_id, session_id),
    INDEX idx_cs_teacher (teacher_id),
    CONSTRAINT chk_cs_marks CHECK (max_marks > 0 AND pass_marks >= 0 AND pass_marks <= max_marks),
    CONSTRAINT fk_cs_class FOREIGN KEY (class_id) REFERENCES classes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cs_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cs_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_cs_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Upgrade Existing Tables (Preserve all records & columns)
-- ----------------------------------------------------------------------------
ALTER TABLE courses
    ADD CONSTRAINT IF NOT EXISTS chk_courses_fees CHECK (fees >= 0);

ALTER TABLE admins
    ADD COLUMN IF NOT EXISTS role VARCHAR(30) NOT NULL DEFAULT 'Super Admin',
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS last_login TIMESTAMP NULL;

ALTER TABLE students
    ADD COLUMN IF NOT EXISTS admission_no VARCHAR(30) NULL,
    ADD COLUMN IF NOT EXISTS admission_date DATE NULL,
    ADD COLUMN IF NOT EXISTS class_id INT NULL,
    ADD COLUMN IF NOT EXISTS section_id INT NULL,
    ADD COLUMN IF NOT EXISTS session_id INT NULL,
    ADD COLUMN IF NOT EXISTS guardian_name VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS guardian_phone VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS status ENUM('Active','Inactive','Graduated') NOT NULL DEFAULT 'Active';

ALTER TABLE students
    ADD UNIQUE INDEX IF NOT EXISTS uq_students_admission_no (admission_no),
    ADD INDEX IF NOT EXISTS idx_students_class_sec (class_id, section_id),
    ADD INDEX IF NOT EXISTS idx_students_status (status),
    ADD CONSTRAINT fk_students_class FOREIGN KEY IF NOT EXISTS (class_id) REFERENCES classes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT fk_students_section FOREIGN KEY IF NOT EXISTS (section_id) REFERENCES sections(id) ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT fk_students_session FOREIGN KEY IF NOT EXISTS (session_id) REFERENCES academic_sessions(id) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE attendance
    ADD COLUMN IF NOT EXISTS class_id INT NULL,
    ADD COLUMN IF NOT EXISTS remarks VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS marked_by INT NULL,
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE attendance
    ADD INDEX IF NOT EXISTS idx_attendance_date (attendance_date),
    ADD CONSTRAINT fk_attendance_class FOREIGN KEY IF NOT EXISTS (class_id) REFERENCES classes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT fk_attendance_admin FOREIGN KEY IF NOT EXISTS (marked_by) REFERENCES admins(id) ON UPDATE CASCADE ON DELETE SET NULL;

-- ----------------------------------------------------------------------------
-- 6. Fee Structures & Upgraded Invoices / Payments (3NF + ACID)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_structures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    structure_name VARCHAR(120) NOT NULL,
    class_id INT NULL,
    course_id INT NULL,
    session_id INT NULL,
    tuition_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    exam_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    library_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    other_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fs_class (class_id),
    INDEX idx_fs_course (course_id),
    CONSTRAINT chk_fs_amounts CHECK (tuition_fee >= 0 AND exam_fee >= 0 AND library_fee >= 0 AND other_fee >= 0),
    CONSTRAINT fk_fs_class FOREIGN KEY (class_id) REFERENCES classes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_fs_course FOREIGN KEY (course_id) REFERENCES courses(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_fs_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE fee_invoices
    ADD COLUMN IF NOT EXISTS invoice_no VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS fee_structure_id INT NULL,
    ADD COLUMN IF NOT EXISTS session_id INT NULL,
    ADD COLUMN IF NOT EXISTS paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS title VARCHAR(150) NOT NULL DEFAULT 'Academic Fee',
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE fee_invoices
    ADD UNIQUE INDEX IF NOT EXISTS uq_invoice_no (invoice_no),
    ADD INDEX IF NOT EXISTS idx_invoice_status (status),
    ADD INDEX IF NOT EXISTS idx_invoice_due (due_date),
    ADD CONSTRAINT IF NOT EXISTS chk_invoice_amounts CHECK (total_amount > 0 AND paid_amount >= 0 AND paid_amount <= total_amount),
    ADD CONSTRAINT fk_invoice_structure FOREIGN KEY IF NOT EXISTS (fee_structure_id) REFERENCES fee_structures(id) ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT fk_invoice_session FOREIGN KEY IF NOT EXISTS (session_id) REFERENCES academic_sessions(id) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE fee_payments
    ADD COLUMN IF NOT EXISTS receipt_no VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS remarks VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS recorded_by INT NULL,
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE fee_payments
    ADD UNIQUE INDEX IF NOT EXISTS uq_receipt_no (receipt_no),
    ADD INDEX IF NOT EXISTS idx_payment_date (payment_date),
    ADD CONSTRAINT IF NOT EXISTS chk_payment_amount CHECK (amount > 0),
    ADD CONSTRAINT fk_payment_admin FOREIGN KEY IF NOT EXISTS (recorded_by) REFERENCES admins(id) ON UPDATE CASCADE ON DELETE SET NULL;

-- ----------------------------------------------------------------------------
-- 7. Examinations, Exam Subjects, Subject Marks & Upgraded Results (3NF)
-- ----------------------------------------------------------------------------
ALTER TABLE exams
    ADD COLUMN IF NOT EXISTS class_id INT NULL,
    ADD COLUMN IF NOT EXISTS session_id INT NULL,
    ADD COLUMN IF NOT EXISTS passing_percentage DECIMAL(5,2) NOT NULL DEFAULT 35.00,
    ADD COLUMN IF NOT EXISTS description VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE exams
    ADD INDEX IF NOT EXISTS idx_exams_class (class_id),
    ADD CONSTRAINT IF NOT EXISTS chk_exam_marks CHECK (total_marks > 0 AND passing_percentage >= 0 AND passing_percentage <= 100),
    ADD CONSTRAINT fk_exams_class FOREIGN KEY IF NOT EXISTS (class_id) REFERENCES classes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT fk_exams_session FOREIGN KEY IF NOT EXISTS (session_id) REFERENCES academic_sessions(id) ON UPDATE CASCADE ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS exam_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    subject_id INT NOT NULL,
    exam_date DATE NULL,
    max_marks DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    pass_marks DECIMAL(6,2) NOT NULL DEFAULT 35.00,
    UNIQUE KEY uq_exam_subject (exam_id, subject_id),
    CONSTRAINT chk_es_marks CHECK (max_marks > 0 AND pass_marks >= 0 AND pass_marks <= max_marks),
    CONSTRAINT fk_es_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_es_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    obtained_marks DECIMAL(6,2) NOT NULL,
    remarks VARCHAR(150) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_exam_student_subject (exam_id, student_id, subject_id),
    INDEX idx_em_student (student_id),
    CONSTRAINT chk_em_marks CHECK (obtained_marks >= 0),
    CONSTRAINT fk_em_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_em_student FOREIGN KEY (student_id) REFERENCES students(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_em_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE results
    ADD COLUMN IF NOT EXISTS status ENUM('Pass','Fail') NULL,
    ADD COLUMN IF NOT EXISTS remarks VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE results
    ADD CONSTRAINT IF NOT EXISTS chk_results_marks CHECK (obtained_marks >= 0);

-- ----------------------------------------------------------------------------
-- 8. Notices & Activity Logs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    content TEXT NOT NULL,
    target_audience ENUM('All','Students','Teachers') NOT NULL DEFAULT 'All',
    class_id INT NULL,
    priority ENUM('Normal','Important','Urgent') NOT NULL DEFAULT 'Normal',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    published_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notices_active (is_active, created_at),
    CONSTRAINT fk_notices_class FOREIGN KEY (class_id) REFERENCES classes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_notices_admin FOREIGN KEY (published_by) REFERENCES admins(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_type ENUM('Admin','Student','System') NOT NULL DEFAULT 'Admin',
    actor_id INT NULL,
    actor_name VARCHAR(100) NULL,
    action VARCHAR(80) NOT NULL,
    module VARCHAR(50) NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_created (created_at),
    INDEX idx_activity_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Safe Initial Seed Data for New Modules (Preserves Existing Records)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO academic_sessions (session_name, start_date, end_date, is_current) VALUES
('2025-2026', '2025-07-01', '2026-06-30', 0),
('2026-2027', '2026-07-01', '2027-06-30', 1);

SET @curr_session_id = (SELECT id FROM academic_sessions WHERE is_current = 1 LIMIT 1);

INSERT IGNORE INTO classes (class_name, class_code, course_id, session_id, capacity)
SELECT CONCAT(c.course_code, ' - Year 1'), CONCAT(c.course_code, '-Y1'), c.id, @curr_session_id, 60
FROM courses c;

INSERT IGNORE INTO sections (class_id, section_name, room_number)
SELECT cl.id, 'A', CONCAT('R-', 100 + cl.id)
FROM classes cl;

INSERT IGNORE INTO teachers (employee_code, first_name, last_name, email, phone, gender, qualification, specialization, joining_date, salary, status) VALUES
('TCH-101', 'Rajesh', 'Sharma', 'rajesh.sharma@school.edu', '9811100001', 'Male', 'M.Tech, Ph.D.', 'Database & Algorithms', '2021-08-01', 55000.00, 'Active'),
('TCH-102', 'Meera', 'Nair', 'meera.nair@school.edu', '9811100002', 'Female', 'M.Sc. Computer Science', 'Web Development & PHP', '2022-07-15', 48000.00, 'Active'),
('TCH-103', 'Vikram', 'Joshi', 'vikram.joshi@school.edu', '9811100003', 'Male', 'MCA', 'Data Science & Python', '2023-01-10', 45000.00, 'Active');

INSERT IGNORE INTO subjects (subject_code, subject_name, description) VALUES
('CS-201', 'Database Management Systems', 'Relational algebra, 3NF normalization, SQL & ACID transactions'),
('CS-202', 'Web Technologies', 'HTML5, CSS3, JavaScript, PHP & MySQL application development'),
('CS-203', 'Data Structures & Algorithms', 'Arrays, linked lists, trees, graphs and sorting'),
('CS-204', 'Operating Systems', 'Process scheduling, memory management and concurrency');

-- Link existing students gracefully without overwriting existing fields
UPDATE students s
SET
    s.admission_no = COALESCE(s.admission_no, CONCAT('ADM-2026-', LPAD(s.id, 4, '0'))),
    s.admission_date = COALESCE(s.admission_date, DATE(s.created_at)),
    s.session_id = COALESCE(s.session_id, @curr_session_id),
    s.class_id = COALESCE(s.class_id, (SELECT cl.id FROM classes cl WHERE cl.course_id = s.course_id LIMIT 1)),
    s.password_hash = COALESCE(s.password_hash, '$2y$10$1ZD3t71IeGMm3LWqCoJcX.Me0XSb9eyIwo6e0YMaI3AXu/UTriydq');

UPDATE students s
SET s.section_id = (SELECT sec.id FROM sections sec WHERE sec.class_id = s.class_id ORDER BY sec.id LIMIT 1)
WHERE s.class_id IS NOT NULL AND s.section_id IS NULL;

-- Assign sample class subjects only if class_subjects is empty
INSERT IGNORE INTO class_subjects (class_id, subject_id, teacher_id, session_id, max_marks, pass_marks)
SELECT cl.id, sub.id,
       (SELECT t.id FROM teachers t ORDER BY t.id LIMIT 1),
       @curr_session_id, 100.00, 35.00
FROM classes cl
JOIN subjects sub ON sub.subject_code IN ('CS-201', 'CS-202')
WHERE NOT EXISTS (SELECT 1 FROM class_subjects LIMIT 1);

-- Default fee structures if empty
INSERT INTO fee_structures (structure_name, class_id, course_id, session_id, tuition_fee, exam_fee, library_fee, other_fee)
SELECT CONCAT(c.course_name, ' Annual Fee'), cl.id, c.id, @curr_session_id,
       GREATEST(c.fees - 5000, 0), 2000.00, 1500.00, 1500.00
FROM courses c
LEFT JOIN classes cl ON cl.course_id = c.id
WHERE NOT EXISTS (SELECT 1 FROM fee_structures LIMIT 1);

-- Default welcome notice if empty
INSERT INTO notices (title, content, target_audience, priority, is_active, published_by)
SELECT 'Welcome to Academic Session 2026-2027',
       'Classes for the 2026-2027 academic session are now active. Students can check their attendance, fee invoices, and exam results via the Student Portal.',
       'All', 'Important', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM notices LIMIT 1);

-- ----------------------------------------------------------------------------
-- 10. SQL Views (Joins, Subqueries, Aggregations)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW v_student_directory AS
SELECT
    s.id,
    s.roll_number,
    s.admission_no,
    s.admission_date,
    CONCAT(s.first_name, IF(s.last_name IS NOT NULL AND s.last_name <> '', CONCAT(' ', s.last_name), '')) AS full_name,
    s.first_name,
    s.last_name,
    s.email,
    s.phone,
    s.gender,
    s.dob,
    s.address,
    s.guardian_name,
    s.guardian_phone,
    s.status,
    s.course_id,
    c.course_name,
    c.course_code,
    s.class_id,
    cl.class_name,
    cl.class_code,
    s.section_id,
    sec.section_name,
    s.session_id,
    sess.session_name,
    s.created_at
FROM students s
LEFT JOIN courses c ON c.id = s.course_id
LEFT JOIN classes cl ON cl.id = s.class_id
LEFT JOIN sections sec ON sec.id = s.section_id
LEFT JOIN academic_sessions sess ON sess.id = s.session_id;

CREATE OR REPLACE VIEW v_student_attendance_summary AS
SELECT
    s.id AS student_id,
    s.roll_number,
    CONCAT(s.first_name, IF(s.last_name IS NOT NULL AND s.last_name <> '', CONCAT(' ', s.last_name), '')) AS full_name,
    s.class_id,
    cl.class_name,
    sec.section_name,
    COUNT(a.id) AS total_days,
    SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_days,
    SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) AS absent_days,
    SUM(CASE WHEN a.status = 'Leave' THEN 1 ELSE 0 END) AS leave_days,
    ROUND(
        CASE WHEN COUNT(a.id) = 0 THEN 0
             ELSE (SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) * 100.0) / COUNT(a.id)
        END, 2
    ) AS attendance_percentage
FROM students s
LEFT JOIN attendance a ON a.student_id = s.id
LEFT JOIN classes cl ON cl.id = s.class_id
LEFT JOIN sections sec ON sec.id = s.section_id
GROUP BY s.id, s.roll_number, s.first_name, s.last_name, s.class_id, cl.class_name, sec.section_name;

CREATE OR REPLACE VIEW v_fee_invoice_summary AS
SELECT
    fi.id,
    fi.invoice_no,
    fi.student_id,
    s.roll_number,
    CONCAT(s.first_name, IF(s.last_name IS NOT NULL AND s.last_name <> '', CONCAT(' ', s.last_name), '')) AS student_name,
    cl.class_name,
    c.course_name,
    fi.title,
    fi.total_amount,
    fi.paid_amount,
    (fi.total_amount - fi.paid_amount) AS pending_amount,
    fi.due_date,
    CASE
        WHEN fi.paid_amount >= fi.total_amount THEN 'Paid'
        WHEN fi.due_date IS NOT NULL AND fi.due_date < CURDATE() AND fi.paid_amount < fi.total_amount THEN 'Overdue'
        WHEN fi.paid_amount > 0 THEN 'Partial'
        ELSE 'Unpaid'
    END AS effective_status,
    fi.status AS stored_status,
    fi.created_at
FROM fee_invoices fi
JOIN students s ON s.id = fi.student_id
LEFT JOIN classes cl ON cl.id = s.class_id
LEFT JOIN courses c ON c.id = s.course_id;

CREATE OR REPLACE VIEW v_exam_result_summary AS
SELECT
    r.id,
    r.exam_id,
    e.exam_name,
    e.exam_date,
    e.total_marks,
    e.passing_percentage,
    r.student_id,
    s.roll_number,
    CONCAT(s.first_name, IF(s.last_name IS NOT NULL AND s.last_name <> '', CONCAT(' ', s.last_name), '')) AS student_name,
    cl.class_name,
    r.obtained_marks,
    r.percentage,
    r.grade,
    r.status,
    r.updated_at
FROM results r
JOIN exams e ON e.id = r.exam_id
JOIN students s ON s.id = r.student_id
LEFT JOIN classes cl ON cl.id = e.class_id;

CREATE OR REPLACE VIEW v_class_subject_details AS
SELECT
    cs.id,
    cs.class_id,
    cl.class_name,
    cl.class_code,
    cs.subject_id,
    sub.subject_code,
    sub.subject_name,
    cs.teacher_id,
    CONCAT(t.first_name, IF(t.last_name IS NOT NULL AND t.last_name <> '', CONCAT(' ', t.last_name), '')) AS teacher_name,
    t.employee_code,
    cs.session_id,
    sess.session_name,
    cs.max_marks,
    cs.pass_marks
FROM class_subjects cs
JOIN classes cl ON cl.id = cs.class_id
JOIN subjects sub ON sub.id = cs.subject_id
LEFT JOIN teachers t ON t.id = cs.teacher_id
LEFT JOIN academic_sessions sess ON sess.id = cs.session_id;
