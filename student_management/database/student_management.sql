CREATE DATABASE IF NOT EXISTS student_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_management;

CREATE TABLE courses (
 id INT AUTO_INCREMENT PRIMARY KEY,
 course_name VARCHAR(100) NOT NULL,
 course_code VARCHAR(30) NOT NULL UNIQUE,
 duration VARCHAR(50),
 fees DECIMAL(10,2) NOT NULL DEFAULT 0
);
CREATE TABLE admins (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(100) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE students (
 id INT AUTO_INCREMENT PRIMARY KEY,
 roll_number VARCHAR(30) NOT NULL UNIQUE,
 first_name VARCHAR(100) NOT NULL,
 last_name VARCHAR(100),
 email VARCHAR(100),
 phone VARCHAR(15),
 gender VARCHAR(20),
 dob DATE,
 address TEXT,
 course_id INT,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_students_name (first_name, last_name),
 CONSTRAINT fk_students_course FOREIGN KEY (course_id) REFERENCES courses(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
CREATE TABLE attendance (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 attendance_date DATE NOT NULL,
 status ENUM('Present','Absent','Leave') NOT NULL,
 UNIQUE KEY uq_student_attendance (student_id, attendance_date),
 FOREIGN KEY (student_id) REFERENCES students(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
CREATE TABLE exams (
 id INT AUTO_INCREMENT PRIMARY KEY,
 exam_name VARCHAR(100) NOT NULL,
 exam_date DATE,
 total_marks DECIMAL(7,2) NOT NULL
);
CREATE TABLE results (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 exam_id INT NOT NULL,
 obtained_marks DECIMAL(7,2) NOT NULL,
 percentage DECIMAL(5,2),
 grade VARCHAR(5),
 UNIQUE KEY uq_student_exam (student_id, exam_id),
 FOREIGN KEY (student_id) REFERENCES students(id) ON UPDATE CASCADE ON DELETE RESTRICT,
 FOREIGN KEY (exam_id) REFERENCES exams(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
CREATE TABLE fee_invoices (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 total_amount DECIMAL(10,2) NOT NULL,
 due_date DATE,
 status VARCHAR(20) NOT NULL DEFAULT 'Unpaid',
 FOREIGN KEY (student_id) REFERENCES students(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
CREATE TABLE fee_payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 invoice_id INT NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 payment_date DATE NOT NULL,
 payment_method VARCHAR(30),
 reference_no VARCHAR(100),
 FOREIGN KEY (invoice_id) REFERENCES fee_invoices(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
INSERT INTO courses (course_name, course_code, duration, fees) VALUES
 ('Bachelor of Computer Applications','BCA','3 Years',60000.00),
 ('Master of Computer Applications','MCA','2 Years',90000.00);
