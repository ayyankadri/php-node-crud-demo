-- Task Manager schema (MySQL) — Task 1-3 of the practical assessment
-- + sprints (working sprint, stats) + AI suggestion feature support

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

CREATE TABLE IF NOT EXISTS sprints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('todo', 'in-progress', 'done') NOT NULL DEFAULT 'todo',
    priority ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    due_date DATE DEFAULT NULL,
    user_id INT NOT NULL,
    sprint_id INT DEFAULT NULL,
    version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_sprint FOREIGN KEY (sprint_id) REFERENCES sprints(id) ON DELETE SET NULL,
    -- Supports "a user's tasks by status" (WHERE user_id = ? AND status = ?)
    KEY idx_tasks_user_status (user_id, status),
    -- Supports admin listing/filtering by status across all users
    KEY idx_tasks_status (status),
    -- Supports sorting/filtering by due date
    KEY idx_tasks_due_date (due_date),
    -- Supports sprint stats/rollups
    KEY idx_tasks_sprint (sprint_id)
);

-- Seed users (password for both = "Password123!", bcrypt hash generated with PHP password_hash())
INSERT INTO users (name, email, password, role) VALUES
('Founder', 'admin@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'admin'),
('Priya Natarajan', 'user@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user'),
('Second User', 'user2@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user');

INSERT INTO sprints (id, name, start_date, end_date) VALUES
(1, 'Sprint 1', '2026-11-24', '2026-12-07');

INSERT INTO tasks (title, description, status, priority, due_date, user_id, sprint_id) VALUES
('Set up project repo', 'Initialize git repo and CI config', 'done', 'medium', '2026-11-20', 2, 1),
('Design database schema', 'Model users and tasks tables with indexes', 'done', 'high', '2026-11-22', 2, 1),
('Build task list API', 'Implement GET /api/tasks with filtering and pagination', 'in-progress', 'high', '2026-11-30', 2, 1),
('Write unit tests', 'Cover auth middleware and task ownership checks', 'todo', 'medium', '2026-12-05', 2, 1),
('Review onboarding docs', 'Check new-hire onboarding guide for accuracy', 'todo', 'low', '2026-12-10', 3, 1),
('Prepare sprint demo', 'Slides + live walkthrough for sprint review', 'in-progress', 'medium', '2026-12-02', 3, 1);
