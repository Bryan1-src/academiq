-- ============================================================
--  AcadIQ – Student Academic Progress Tracker
--  MySQL Database Schema
--  Run this file once to set up your database
-- ============================================================

CREATE DATABASE IF NOT EXISTS academiq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE academiq;

-- ─────────────────────────────────────────────────
--  USERS & ROLES
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS roles (
    id       TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(20) NOT NULL UNIQUE   -- 'admin','teacher','student'
);

INSERT IGNORE INTO roles (name) VALUES ('admin'), ('teacher'), ('student');

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(60)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id       TINYINT UNSIGNED NOT NULL,
    full_name     VARCHAR(120) NOT NULL,
    email         VARCHAR(120),
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
);

-- ─────────────────────────────────────────────────
--  CLASSES
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS classes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(60)  NOT NULL,           -- e.g. S6 PCB
    academic_year YEAR        NOT NULL DEFAULT 2025,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────────────
--  TEACHERS
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS teachers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL UNIQUE,
    phone      VARCHAR(20),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────────────
--  SUBJECTS
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS subjects (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(80)  NOT NULL,
    code       VARCHAR(10)  NOT NULL UNIQUE,
    teacher_id INT UNSIGNED,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
);

-- ─────────────────────────────────────────────────
--  CLASS–SUBJECT mapping
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS class_subjects (
    class_id   INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (class_id, subject_id),
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────────────
--  STUDENTS
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS students (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL UNIQUE,
    reg_number     VARCHAR(20)  NOT NULL UNIQUE,
    class_id       INT UNSIGNED NOT NULL,
    combination    VARCHAR(20),
    gender         ENUM('M','F') NOT NULL,
    date_of_birth  DATE,
    academic_year  YEAR NOT NULL DEFAULT 2025,
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (class_id)  REFERENCES classes(id)  ON DELETE RESTRICT
);

-- ─────────────────────────────────────────────────
--  ACADEMIC TERMS
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS terms (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    term_number   TINYINT UNSIGNED NOT NULL,        -- 1, 2, 3
    academic_year YEAR NOT NULL DEFAULT 2025,
    start_date    DATE,
    end_date      DATE,
    is_active     TINYINT(1) DEFAULT 0,
    UNIQUE KEY uq_term_year (term_number, academic_year)
);

-- ─────────────────────────────────────────────────
--  MARKS
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS marks (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id    INT UNSIGNED NOT NULL,
    subject_id    INT UNSIGNED NOT NULL,
    term_id       INT UNSIGNED NOT NULL,
    test_score    DECIMAL(5,2) DEFAULT 0  COMMENT 'out of 20',
    assignment    DECIMAL(5,2) DEFAULT 0  COMMENT 'out of 20',
    exam_score    DECIMAL(5,2) DEFAULT 0  COMMENT 'out of 80',
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mark (student_id, subject_id, term_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id)    REFERENCES terms(id)    ON DELETE CASCADE
);

-- Computed columns view for easy querying
CREATE OR REPLACE VIEW v_marks AS
SELECT
    m.*,
    (m.test_score + m.assignment + m.exam_score)                          AS total,
    ROUND((m.test_score + m.assignment + m.exam_score) / 120 * 100, 2)    AS percentage,
    CASE
        WHEN ROUND((m.test_score+m.assignment+m.exam_score)/120*100,2) >= 80 THEN 'A'
        WHEN ROUND((m.test_score+m.assignment+m.exam_score)/120*100,2) >= 70 THEN 'B'
        WHEN ROUND((m.test_score+m.assignment+m.exam_score)/120*100,2) >= 60 THEN 'C'
        WHEN ROUND((m.test_score+m.assignment+m.exam_score)/120*100,2) >= 50 THEN 'D'
        ELSE 'F'
    END AS grade
FROM marks m;

-- ─────────────────────────────────────────────────
--  ATTENDANCE
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS attendance (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   INT UNSIGNED NOT NULL,
    term_id      INT UNSIGNED NOT NULL,
    days_present SMALLINT UNSIGNED DEFAULT 0,
    total_days   SMALLINT UNSIGNED DEFAULT 48,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_att (student_id, term_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id)    REFERENCES terms(id)    ON DELETE CASCADE
);

-- ─────────────────────────────────────────────────
--  TEACHER REMARKS
-- ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS remarks (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id  INT UNSIGNED NOT NULL,
    teacher_id  INT UNSIGNED NOT NULL,
    subject_id  INT UNSIGNED NOT NULL,
    term_id     INT UNSIGNED NOT NULL,
    comment     TEXT NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id)  ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)  ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id)  ON DELETE CASCADE,
    FOREIGN KEY (term_id)    REFERENCES terms(id)     ON DELETE CASCADE
);

-- ─────────────────────────────────────────────────
--  SAMPLE DATA
-- ─────────────────────────────────────────────────

-- Terms
INSERT IGNORE INTO terms (term_number, academic_year, start_date, end_date, is_active) VALUES
(1, 2025, '2025-01-20', '2025-04-11', 0),
(2, 2025, '2025-05-05', '2025-08-08', 1),
(3, 2025, '2025-09-01', '2025-11-28', 0);

-- Classes
INSERT IGNORE INTO classes (id, name, academic_year) VALUES
(1, 'S6 PCB', 2025),
(2, 'S5 MCB', 2025),
(3, 'S4 PCE', 2025),
(4, 'S6 MCE', 2025),
(5, 'S6 MPC', 2025);

-- NOTE: Passwords stored as plaintext here.
-- Visit /setup.php after import to hash them with bcrypt.
INSERT IGNORE INTO users (id, username, password_hash, role_id, full_name, email) VALUES
(1, 'admin',  'admin123',   1, 'Dr. Sarah Mutesi',         'admin@academiq.rw'),
(2, 'pierre', 'teacher123', 2, 'Mr. Pierre Habimana',      'pierre@academiq.rw'),
(3, 'alice',  'teacher123', 2, 'Ms. Alice Uwimana',        'alice@academiq.rw'),
(4, 'jb',     'student123', 3, 'Jean-Baptiste Nkurunziza', 'jb@academiq.rw'),
(5, 'amina',  'student123', 3, 'Amina Uwase',              'amina@academiq.rw'),
(6, 'eric',   'student123', 3, 'Eric Hakizimana',          'eric@academiq.rw'),
(7, 'grace',  'student123', 3, 'Grace Mukamana',           'grace@academiq.rw'),
(8, 'david',  'teacher123', 2, 'Mr. David Kayumba',        'david@academiq.rw');

-- Teachers
INSERT IGNORE INTO teachers (id, user_id, phone) VALUES
(1, 2, '+250788000001'),
(2, 3, '+250788000002'),
(3, 8, '+250788000003'),
(4, 9, '+250788000004'),
(5, 10, '+250788000005'),
(6, 11, '+250788000006');

-- Additional teachers for new subjects
INSERT IGNORE INTO users (id, username, password_hash, role_id, full_name, email) VALUES
(9, 'mwamba', 'teacher123', 2, 'Mr. Emmanuel Mwamba', 'mwamba@academiq.rw'),
(10, 'irakoze', 'teacher123', 2, 'Ms. Jeanne Irakoze', 'irakoze@academiq.rw'),
(11, 'ntAGABO', 'teacher123', 2, 'Mr. Pierre NtAGABO', 'ntagabo@academiq.rw');

-- Subjects
INSERT IGNORE INTO subjects (id, name, code, teacher_id) VALUES
(1, 'Mathematics',      'MATH', 1),
(2, 'Physics',         'PHY',  4),
(3, 'Chemistry',       'CHEM', 1),
(4, 'Biology',         'BIO',  2),
(5, 'Geography',       'GEO',  2),
(6, 'English',         'ENG',  3),
(7, 'Kinyarwanda',     'KIN',  3),
(8, 'Economics',       'ECON', 5),
(9, 'Computer Science', 'COMP', 6),
(10, 'History',        'HIST', 5);

-- Class–Subject mappings
-- S6 PCB (Class 1): Mathematics, Physics, Chemistry, Biology, English
INSERT IGNORE INTO class_subjects VALUES
(1,1),(1,2),(1,3),(1,4),(1,6),
-- S5 MCB (Class 2): Mathematics, Chemistry, Biology, Geography, English  
(2,1),(2,3),(2,4),(2,5),(2,6),
-- S4 PCE (Class 3): Mathematics, Geography, English, Kinyarwanda, History
(3,1),(3,5),(3,6),(3,7),(3,10),
-- S6 MCE (Class 4): Mathematics, Computer Science, Economics, Chemistry, English
(4,1),(4,9),(4,8),(4,3),(4,6),
-- S6 MPC (Class 5): Mathematics, Computer Science, Physics, Chemistry, English
(5,1),(5,9),(5,2),(5,3),(5,6);

-- Students
INSERT IGNORE INTO students (id, user_id, reg_number, class_id, combination, gender, date_of_birth) VALUES
(1, 4, 'STD-001', 1, 'PCB', 'M', '2007-03-12'),
(2, 5, 'STD-002', 1, 'PCB', 'F', '2007-06-23'),
(3, 6, 'STD-003', 2, 'MCB', 'M', '2008-01-15'),
(4, 7, 'STD-004', 2, 'MCB', 'F', '2008-09-08');

-- Marks (term 1)
INSERT IGNORE INTO marks (student_id, subject_id, term_id, test_score, assignment, exam_score) VALUES
(1,1,1, 18,14,72),(1,2,1, 16,17,65),(1,3,1, 15,16,68),(1,4,1, 19,18,78),(1,6,1, 17,15,71),
(2,1,1, 14,13,58),(2,2,1, 12,14,55),(2,3,1, 16,15,62),(2,6,1, 15,14,60),
(3,1,1, 20,20,88),(3,4,1, 18,17,79),(3,6,1, 16,17,72),
(4,1,1, 11,12,42),(4,4,1,  9,10,38),(4,6,1, 13,12,52);

-- Marks (term 2)
INSERT IGNORE INTO marks (student_id, subject_id, term_id, test_score, assignment, exam_score) VALUES
(1,1,2, 20,18,80),(1,2,2, 18,19,75),(1,3,2, 17,17,74),(1,4,2, 20,19,82),(1,6,2, 19,18,76),
(2,1,2, 15,14,62),(2,3,2, 17,16,65),(2,6,2, 16,15,64),
(3,1,2, 20,19,90),(3,4,2, 19,18,82),
(4,1,2, 13,13,48),(4,4,2, 11,12,44);

-- Attendance
INSERT IGNORE INTO attendance (student_id, term_id, days_present, total_days) VALUES
(1,1,42,48),(1,2,45,48),
(2,1,38,48),(2,2,40,48),
(3,1,46,48),(3,2,47,48),
(4,1,30,48),(4,2,33,48);

-- Remarks
INSERT IGNORE INTO remarks (student_id, teacher_id, subject_id, term_id, comment) VALUES
(1,1,1,1,'Jean-Baptiste shows excellent analytical skills. Needs to work on speed during exams.'),
(1,1,2,1,'Good understanding of concepts. Practical work is outstanding. Keep it up!'),
(1,1,1,2,'Significant improvement this term! Consistently scoring top marks. Outstanding work.'),
(2,1,1,1,'Amina needs to dedicate more time to practice problems. The potential is clearly there.'),
(3,1,1,1,'Eric is exceptional – top performer in the class. Impressive consistency.'),
(4,1,1,1,'Grace is struggling. Recommend extra tutoring sessions and more consistent attendance.');
