-- Task Manager schema (MySQL) — Task 1-3 of the practical assessment

CREATE DATABASE IF NOT EXISTS taskmanager;
USE taskmanager;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_users_email (email)
);

CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('todo', 'in-progress', 'done') NOT NULL DEFAULT 'todo',
    priority ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    due_date DATE DEFAULT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    -- Supports "a user's tasks by status" (WHERE user_id = ? AND status = ?)
    KEY idx_tasks_user_status (user_id, status),
    -- Supports admin listing/filtering by status across all users
    KEY idx_tasks_status (status),
    -- Supports sorting/filtering by due date
    KEY idx_tasks_due_date (due_date)
);

-- Seed users (password for both = "Password123!", bcrypt hash generated with PHP password_hash())
INSERT INTO users (name, email, password, role) VALUES
('Site Admin', 'admin@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'admin'),
('Regular User', 'user@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user'),
('Second User', 'user2@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user');

INSERT INTO tasks (title, description, status, priority, due_date, user_id) VALUES
('Set up project repo', 'Initialize git repo and CI config', 'done', 'medium', '2026-11-20', 2),
('Design database schema', 'Model users and tasks tables with indexes', 'done', 'high', '2026-11-22', 2),
('Build task list API', 'Implement GET /api/tasks with filtering and pagination', 'in-progress', 'high', '2026-11-30', 2),
('Write unit tests', 'Cover auth middleware and task ownership checks', 'todo', 'medium', '2026-12-05', 2),
('Review onboarding docs', 'Check new-hire onboarding guide for accuracy', 'todo', 'low', '2026-12-10', 3),
('Prepare sprint demo', 'Slides + live walkthrough for sprint review', 'in-progress', 'medium', '2026-12-02', 3);
