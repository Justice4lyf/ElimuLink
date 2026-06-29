-- =====================================================================
--  ElimuLink - Database Schema + Sample Data
--  Run in phpMyAdmin (XAMPP) or:  mysql -u root < elimulink.sql
--  Demo password for ALL sample accounts: demo123
-- =====================================================================

DROP DATABASE IF EXISTS elimulink;
CREATE DATABASE elimulink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE elimulink;

-- ---------------------------------------------------------------------
--  Admins
-- ---------------------------------------------------------------------
CREATE TABLE admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
--  Schools  (also act as a login account for school staff)
-- ---------------------------------------------------------------------
CREATE TABLE schools (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150) NOT NULL,
    region        VARCHAR(100) NOT NULL,
    phone         VARCHAR(40),
    email         VARCHAR(150) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    address       VARCHAR(255),
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
--  Parents / Guardians
-- ---------------------------------------------------------------------
CREATE TABLE parents (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(40),
    password      VARCHAR(255) NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
--  Students
-- ---------------------------------------------------------------------
CREATE TABLE students (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    school_id   INT NOT NULL,
    name        VARCHAR(120) NOT NULL,
    class       VARCHAR(60) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
--  Student <-> Guardian link (max 2 guardians per student, app-enforced)
-- ---------------------------------------------------------------------
CREATE TABLE student_guardians (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    parent_id  INT NOT NULL,
    UNIQUE KEY uniq_link (student_id, parent_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id)  REFERENCES parents(id)  ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
--  Grades
-- ---------------------------------------------------------------------
CREATE TABLE grades (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT NOT NULL,
    subject     VARCHAR(80) NOT NULL,
    exam_name   VARCHAR(120) NOT NULL,
    score       DECIMAL(6,2) NOT NULL,
    max_marks   DECIMAL(6,2) NOT NULL DEFAULT 100,
    term        VARCHAR(40) DEFAULT 'Term I',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
--  Attendance
-- ---------------------------------------------------------------------
CREATE TABLE attendance (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT NOT NULL,
    date        DATE NOT NULL,
    status      ENUM('present','absent') NOT NULL DEFAULT 'present',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_attendance (student_id, date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
--  Behavior
-- ---------------------------------------------------------------------
CREATE TABLE behavior (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT NOT NULL,
    date        DATE NOT NULL,
    rating      TINYINT NOT NULL DEFAULT 3,   -- 1 (poor) .. 5 (excellent)
    comment     VARCHAR(255),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
--  News & Events  (school_id NULL = system-wide / admin post)
-- ---------------------------------------------------------------------
CREATE TABLE news (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    school_id   INT DEFAULT NULL,
    title       VARCHAR(180) NOT NULL,
    body        TEXT NOT NULL,
    type        ENUM('news','event') NOT NULL DEFAULT 'news',
    event_date  DATE DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
--  Activity logs
-- ---------------------------------------------------------------------
CREATE TABLE activity_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    actor_type  VARCHAR(20) NOT NULL,   -- admin / school / parent / system
    actor_name  VARCHAR(120),
    action      VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
--  SAMPLE DATA  (password for every account = demo123, stored plaintext
--  for demo convenience; new accounts created in-app are bcrypt-hashed)
-- =====================================================================

-- Admin
INSERT INTO admins (name, email, password) VALUES
('System Admin', 'admin@elimulink.co.tz', 'demo123');

-- Schools  (login: email / demo123)
INSERT INTO schools (name, region, phone, email, password, address) VALUES
('Kibaha Secondary School',   'Coast Region',     '+255 712 345 678', 'kibaha@elimulink.co.tz',   'demo123', 'Kibaha, Pwani'),
('Iloru Secondary School',    'Arusha Region',    '+255 754 123 456', 'iloru@elimulink.co.tz',    'demo123', 'Arusha Mjini'),
('Nyamagana Secondary School','Mwanza Region',    '+255 713 888 999', 'nyamagana@elimulink.co.tz','demo123', 'Nyamagana, Mwanza'),
('Kigamboni Secondary School','Dar es Salaam',    '+255 769 234 567', 'kigamboni@elimulink.co.tz','demo123', 'Kigamboni, DSM');

-- Parents (login: email / demo123)
INSERT INTO parents (name, email, phone, password) VALUES
('Grace Mwinyi',  'grace@elimulink.co.tz',  '+255 700 111 222', 'demo123'),
('Joseph Kimaro', 'joseph@elimulink.co.tz', '+255 700 333 444', 'demo123');

-- Students (Grace is guardian of Amos & Neema; Joseph of John)
INSERT INTO students (school_id, name, class) VALUES
(1, 'Amos Mwinyi', 'Form 2A'),
(1, 'Neema Mwinyi','Form 1C'),
(1, 'John Kimaro', 'Form 3B');

-- Guardian links
INSERT INTO student_guardians (student_id, parent_id) VALUES
(1, 1),   -- Amos -> Grace
(2, 1),   -- Neema -> Grace
(3, 2);   -- John  -> Joseph

-- Grades for Amos (student 1)
INSERT INTO grades (student_id, subject, exam_name, score, max_marks, term) VALUES
(1, 'Mathematics',     'Mid Term', 76, 100, 'Term II'),
(1, 'English Language', 'Mid Term', 82, 100, 'Term II'),
(1, 'Biology',         'Mid Term', 70, 100, 'Term II'),
(1, 'Chemistry',       'Mid Term', 68, 100, 'Term II'),
(1, 'History',         'Mid Term', 85, 100, 'Term II');

-- Grades for Neema (student 2)
INSERT INTO grades (student_id, subject, exam_name, score, max_marks, term) VALUES
(2, 'Mathematics', 'Mid Term', 64, 100, 'Term II'),
(2, 'English',     'Mid Term', 78, 100, 'Term II'),
(2, 'Geography',   'Mid Term', 81, 100, 'Term II');

-- Grades for John (student 3)
INSERT INTO grades (student_id, subject, exam_name, score, max_marks, term) VALUES
(3, 'Mathematics', 'Mid Term', 55, 100, 'Term II'),
(3, 'Physics',     'Mid Term', 72, 100, 'Term II'),
(3, 'Chemistry',   'Mid Term', 69, 100, 'Term II');

-- Attendance for Amos (recent days)
INSERT INTO attendance (student_id, date, status) VALUES
(1, '2026-06-22', 'present'),
(1, '2026-06-23', 'present'),
(1, '2026-06-24', 'absent'),
(1, '2026-06-25', 'present'),
(1, '2026-06-26', 'present');

-- Behavior for Amos
INSERT INTO behavior (student_id, date, rating, comment) VALUES
(1, '2026-06-20', 5, 'Very respectful and helpful in class.'),
(1, '2026-06-24', 4, 'Good participation, slightly late once.'),
(1, '2026-06-26', 4, 'Completed all assignments on time.');

-- School news & events
INSERT INTO news (school_id, title, body, type, event_date) VALUES
(1, 'End of Term II Examinations', 'Examinations will begin on 10th July 2026. Please ensure all fees are cleared.', 'news', NULL),
(1, 'Parents Meeting', 'All parents are invited on 5th July 2026 at 10:00 AM in the main hall.', 'news', NULL),
(1, 'Sports Day',   'Annual inter-house sports competition.', 'event', '2026-07-12'),
(1, 'Science Fair', 'Students showcase their science projects.', 'event', '2026-07-18'),
(1, 'End of Term II','School closes for the term break.', 'event', '2026-07-25');

-- System-wide news (admin)
INSERT INTO news (school_id, title, body, type) VALUES
(NULL, 'School holiday notice', 'National schools will observe the mid-year holiday as announced by the Ministry of Education.', 'news');

-- Activity logs
INSERT INTO activity_logs (actor_type, actor_name, action) VALUES
('admin',  'System Admin',            'New school registered: Mwenge Secondary School'),
('admin',  'System Admin',            'Updated system news: School holiday notice'),
('school', 'Kibaha Secondary School', 'Added grade for Form 2A'),
('school', 'Kibaha Secondary School', 'Marked attendance for Form 1C');
