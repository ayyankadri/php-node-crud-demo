-- Postgres seed for the Task 5 (bonus) Node.js/Express variant.
-- Mirrors the MySQL schema/data in init.sql so both stacks demo identically.

CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tasks (
    id SERIAL PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'todo' CHECK (status IN ('todo', 'in-progress', 'done')),
    priority VARCHAR(10) NOT NULL DEFAULT 'medium' CHECK (priority IN ('low', 'medium', 'high')),
    due_date DATE,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_tasks_user_status ON tasks (user_id, status);
CREATE INDEX IF NOT EXISTS idx_tasks_status ON tasks (status);

INSERT INTO users (name, email, password, role) VALUES
('Site Admin', 'admin@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'admin'),
('Regular User', 'user@demo.com', '$2y$10$k7kypV5uMP9kOb3t6yz/f.16HieneijHo9toMq1HHdS1T80KEavxC', 'user');

INSERT INTO tasks (title, description, status, priority, due_date, user_id) VALUES
('Set up project repo', 'Initialize git repo and CI config', 'done', 'medium', '2026-11-20', 2),
('Build task list API', 'Implement GET /api/tasks with filtering and pagination', 'in-progress', 'high', '2026-11-30', 2),
('Write unit tests', 'Cover auth middleware and task ownership checks', 'todo', 'medium', '2026-12-05', 2);
