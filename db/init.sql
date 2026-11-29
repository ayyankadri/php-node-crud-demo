-- Initial schema & seed data for PHP + Node.js CRUD demo

CREATE DATABASE IF NOT EXISTS crud_demo;
USE crud_demo;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    position VARCHAR(100) DEFAULT NULL,
    department VARCHAR(100) DEFAULT NULL,
    salary DECIMAL(10,2) DEFAULT 0,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Default users (password for all three = "Password123!")
-- Hash generated with PHP password_hash() using BCRYPT
INSERT INTO users (name, email, password, role) VALUES
('Super Admin', 'superadmin@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'superadmin'),
('Admin User', 'admin@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'admin'),
('Normal User', 'user@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user');

INSERT INTO employees (name, email, position, department, salary, created_by) VALUES
('John Carter', 'john.carter@example.com', 'Backend Developer', 'Engineering', 65000.00, 1),
('Maria Lopez', 'maria.lopez@example.com', 'UI/UX Designer', 'Design', 55000.00, 1),
('Ahmed Khan', 'ahmed.khan@example.com', 'QA Engineer', 'Engineering', 48000.00, 2);
