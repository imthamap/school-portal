CREATE DATABASE school_db;
USE school_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('teacher','student') NOT NULL
);

CREATE TABLE students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    fullname VARCHAR(100),
    course VARCHAR(100),
    year_level VARCHAR(20),
    FOREIGN KEY(user_id) REFERENCES users(id)
);

CREATE TABLE teachers (
    teacher_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    fullname VARCHAR(100),
    FOREIGN KEY(user_id) REFERENCES users(id)
);

CREATE TABLE subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20),
    subject_name VARCHAR(100)
);

CREATE TABLE grades (
    grade_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    subject_id INT,
    grade DECIMAL(5,2),
    FOREIGN KEY(student_id) REFERENCES students(student_id),
    FOREIGN KEY(subject_id) REFERENCES subjects(subject_id)
);

CREATE TABLE announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200),
    message TEXT,
    date_posted TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users(username,password,role)
VALUES
('teacher','teacher123','teacher'),
('student','student123','student');

INSERT INTO teachers(user_id,fullname)
VALUES
(1,'John Smith');

INSERT INTO students(user_id,fullname,course,year_level)
VALUES
(2,'Juan Dela Cruz','BSIT','1st Year');

INSERT INTO subjects(subject_code,subject_name)
VALUES
('IT101','Introduction to Computing'),
('IT102','Programming 1'),
('IT103','Web Development');

INSERT INTO grades(student_id,subject_id,grade)
VALUES
(1,1,95),
(1,2,92),
(1,3,96);

INSERT INTO announcements(title,message)
VALUES
('Welcome','Welcome to our School Portal!'),
('Orientation','Orientation will be held next Monday.');