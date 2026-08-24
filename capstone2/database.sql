-- USERS
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role ENUM('student','faculty','admin')
);

-- GRADE SLIPS
CREATE TABLE grade_slips (
    slip_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    file_path VARCHAR(255),
    upload_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending','approved','rejected'),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- RECOGNITION
CREATE TABLE recognition (
    recognition_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    gpa DECIMAL(3,2),
    recognition_type VARCHAR(50),
    semester VARCHAR(20),
    school_year VARCHAR(20),
    status ENUM('active','inactive'),
    generated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- NOTIFICATIONS
CREATE TABLE notifications (
    notif_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    message TEXT,
    sent_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- REPORTS
CREATE TABLE reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    created_by INT,
    report_type VARCHAR(50),
    content TEXT,
    generated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- CRITERIA
CREATE TABLE criteria (
    criteria_id INT AUTO_INCREMENT PRIMARY KEY,
    min_gpa DECIMAL(3,2),
    recognition_type VARCHAR(50)
);

-- GRADES
CREATE TABLE grades (
    grade_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    subject_code VARCHAR(20),
    subject_name VARCHAR(100),
    grade DECIMAL(4,2),
    semester VARCHAR(20),
    school_year VARCHAR(20),
    confirmed TINYINT(1) DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- SAMPLE DATA
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@trimex.edu', MD5('admin123'), 'admin'),
('Student User', 'student@trimex.edu', MD5('student123'), 'student'),
('Faculty User', 'faculty@trimex.edu', MD5('faculty123'), 'faculty');

INSERT INTO grade_slips (user_id, file_path, status) VALUES
(2, 'uploads/gradeslip1.pdf', 'pending'),
(2, 'uploads/gradeslip2.jpg', 'approved');

INSERT INTO criteria (min_gpa, recognition_type) VALUES
(1.75, 'Dean''s List'),
(2.00, 'Honors');

INSERT INTO grades (user_id, subject_code, subject_name, grade, semester, school_year, confirmed) VALUES
(2, 'MATH101', 'College Algebra', 1.50, '1st', '2023-2024', 1),
(2, 'ENG101', 'English Communication', 1.75, '1st', '2023-2024', 1); 