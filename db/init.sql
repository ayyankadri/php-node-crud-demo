-- Task Manager schema (MySQL) — Task 1-3 of the practical assessment
-- + sprints (working sprint, stats) + AI suggestion feature support
-- + projects (P03/P11 slice of the WorkOS 2027 brief: project grouping + Kanban board)
-- + subtasks + dependencies (P10 slice: nested subtasks, dependency completion gate)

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

CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_projects_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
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
    project_id INT DEFAULT NULL,
    parent_task_id INT DEFAULT NULL,
    version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_sprint FOREIGN KEY (sprint_id) REFERENCES sprints(id) ON DELETE SET NULL,
    CONSTRAINT fk_tasks_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    CONSTRAINT fk_tasks_parent FOREIGN KEY (parent_task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    -- Supports "a user's tasks by status" (WHERE user_id = ? AND status = ?)
    KEY idx_tasks_user_status (user_id, status),
    -- Supports admin listing/filtering by status across all users
    KEY idx_tasks_status (status),
    -- Supports sorting/filtering by due date
    KEY idx_tasks_due_date (due_date),
    -- Supports sprint stats/rollups
    KEY idx_tasks_sprint (sprint_id),
    -- Supports the Kanban board / project filter (WHERE project_id = ?, grouped by status)
    KEY idx_tasks_project_status (project_id, status),
    -- Supports listing a task's subtasks (WHERE parent_task_id = ?)
    KEY idx_tasks_parent (parent_task_id)
);

CREATE TABLE IF NOT EXISTS task_dependencies (
    task_id INT NOT NULL,
    depends_on_task_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (task_id, depends_on_task_id),
    CONSTRAINT fk_dep_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT fk_dep_depends_on FOREIGN KEY (depends_on_task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT chk_dep_not_self CHECK (task_id <> depends_on_task_id),
    -- Supports "what does this task depend on" and the completion gate check
    KEY idx_dep_task (task_id),
    -- Supports "what depends on this task" (for cycle detection and future UI)
    KEY idx_dep_depends_on (depends_on_task_id)
);

-- Seed users (password for both = "Password123!", bcrypt hash generated with PHP password_hash())
INSERT INTO users (name, email, password, role) VALUES
('Founder', 'admin@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'admin'),
('Priya Natarajan', 'user@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user'),
('Second User', 'user2@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user');

INSERT INTO sprints (id, name, start_date, end_date) VALUES
(1, 'Sprint 1', '2026-11-24', '2026-12-07');

INSERT INTO projects (id, name, description, created_by) VALUES
(1, 'Website Relaunch', 'Rebuild the marketing site and task manager demo app', 1),
(2, 'Internal Tools', 'Smaller internal utilities and cleanup work', 1);

INSERT INTO tasks (id, title, description, status, priority, due_date, user_id, sprint_id, project_id) VALUES
(1, 'Set up project repo', 'Initialize git repo and CI config', 'done', 'medium', '2026-11-20', 2, 1, 1),
(2, 'Design database schema', 'Model users and tasks tables with indexes', 'done', 'high', '2026-11-22', 2, 1, 1),
(3, 'Build task list API', 'Implement GET /api/tasks with filtering and pagination', 'in-progress', 'high', '2026-11-30', 2, 1, 1),
(4, 'Write unit tests', 'Cover auth middleware and task ownership checks', 'todo', 'medium', '2026-12-05', 2, 1, 1),
(5, 'Review onboarding docs', 'Check new-hire onboarding guide for accuracy', 'todo', 'low', '2026-12-10', 3, 1, 2),
(6, 'Prepare sprint demo', 'Slides + live walkthrough for sprint review', 'in-progress', 'medium', '2026-12-02', 3, 1, 2);

-- Seed a subtask (nested under "Write unit tests") and a dependency (task 4
-- can't be marked done until task 3, which it depends on, is done) so the
-- feature has real, visible demo data.
INSERT INTO tasks (title, description, status, priority, user_id, sprint_id, project_id, parent_task_id) VALUES
('Cover ownership-check edge cases', 'Other-user access, admin override, missing task', 'todo', 'medium', 2, 1, 1, 4);

INSERT INTO task_dependencies (task_id, depends_on_task_id) VALUES
(4, 3);
