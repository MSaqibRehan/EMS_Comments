-- ems_comments SQL schema and seed
CREATE DATABASE IF NOT EXISTS ems_comments CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ems_comments;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('superadmin','admin','teacher') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(50) NOT NULL
);

CREATE TABLE sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_id INT NOT NULL,
  title VARCHAR(50) NOT NULL,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);

CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(100) NOT NULL
);

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  roll_no VARCHAR(20) DEFAULT NULL,
  name VARCHAR(200) NOT NULL,
  class_id INT NOT NULL,
  section_id INT,
  gender ENUM('M','F') DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL
);

CREATE TABLE teacher_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  class_id INT NOT NULL,
  section_id INT DEFAULT NULL,
  subject_id INT NOT NULL,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

CREATE TABLE month_entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL,
  month INT NOT NULL,
  title VARCHAR(255),
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  is_active ENUM('Y','N') DEFAULT 'Y',
  UNIQUE KEY ux_month (year, month)
);

CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  month_entry_id INT NOT NULL,
  class_id INT NOT NULL,
  section_id INT DEFAULT NULL,
  subject_id INT NOT NULL,
  teacher_id INT NOT NULL,
  student_id INT NOT NULL,
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (month_entry_id) REFERENCES month_entries(id) ON DELETE CASCADE,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  UNIQUE KEY ux_unique (month_entry_id, class_id, section_id, subject_id, student_id)
);

-- Seed basic data (you should replace passwords by running PHP password_hash)
INSERT INTO classes (title) VALUES ('Class 1'),('Class 2'),('Class 3'),('Class 4'),('Class 5'),('Class 6'),('Class 7'),('Class 8'),('Class 9'),('Class 10');
INSERT INTO sections (class_id, title) VALUES (1,'Apple'),(1,'Orange'),(1,'Peaches'),(8,'BM'),(8,'BE'),(8,'Girls'),(8,'Boys');
INSERT INTO subjects (title) VALUES ('English'),('Math'),('Science'),('Computer'),('Pakistan Studies'),('Islamiyat');

-- Create a superadmin and sample admin/teacher (passwords are 'admin123' and 'teacher123' but hashed values are placeholders)
-- Replace the password hashes by using PHP password_hash before use.
INSERT INTO users (name,email,password,role) VALUES
('Super Admin','superadmin@school.local','$2y$10$replace_with_real_hash','superadmin'),
('Admin HOD','admin@school.local','$2y$10$replace_with_real_hash','admin'),
('Ali Teacher','ali@school.local','$2y$10$replace_with_real_hash','teacher');

-- Sample students (update class_id and section_id as per your IDs)
INSERT INTO students (roll_no,name,class_id,section_id,gender) VALUES
('1','Ahmed',8,4,'M'),
('2','Sana',8,6,'F'),
('3','Bilal',8,5,'M');
