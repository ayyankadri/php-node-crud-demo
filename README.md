# PHP + Node.js CRUD Demo (Dockerized)

A small demo project built to show:

- A **PHP + MySQL** CRUD application with three roles: **Super Admin**, **Admin**, **User**.
- A separate **Node.js (Express)** REST API backend with JWT auth, talking to the same MySQL database.
- **Integration between PHP and Node.js**: the PHP app's Employees module does not talk to MySQL directly — it calls the Node.js API over HTTP (see `php-app/includes/node_client.php`), which proves the two stacks are wired together.
- Everything runs via **Docker Compose** (3 containers: `php-app`, `node-api`, `mysql`).

## Architecture

```
Browser --> PHP app (Apache, port 8080) --> Node.js API (Express, port 4000) --> MySQL (port 3307)
                 |__ users table (direct PDO/MySQL access, managed in PHP)
```

- `php-app/` — PHP 8.2 + Apache. Handles login/sessions, user management (direct MySQL), and proxies all employee CRUD to the Node API.
- `node-api/` — Node.js 20 + Express + mysql2 + JWT. Exposes `/api/auth/login` and `/api/employees` (CRUD), plus `/health`.
- `db/init.sql` — schema + seed data, auto-loaded by the MySQL container on first boot.

## Roles

| Role        | Users module                       | Employees module (via Node API)       |
|-------------|-------------------------------------|----------------------------------------|
| Super Admin | create/delete any user, assign roles| create, edit, **delete** employees      |
| Admin       | create users, view users list       | create, edit employees (no delete)      |
| User        | no access                           | read-only                               |

## Demo accounts

Password for all seeded accounts: `Password123!`

- `superadmin@demo.com`
- `admin@demo.com`
- `user@demo.com`

## Running with Docker

```powershell
cp .env.example .env
docker compose up --build
```

- PHP app: http://localhost:8080
- Node API: http://localhost:4000/health
- MySQL: localhost:3307 (user `root`, password `root` by default)

## Running locally without Docker (optional)

**Node API**

```powershell
cd node-api
cp .env.example .env   # set DB_HOST=127.0.0.1, DB_PORT matching your local MySQL
npm install
npm run dev
```

**PHP app**

Point an Apache/PHP (e.g. XAMPP) vhost at `php-app/`, and set the same `DB_*` / `NODE_API_URL` environment variables (or edit the defaults in `php-app/config/config.php`), then import `db/init.sql` into your MySQL server.

## Security notes

This is a demo/portfolio project. Before using any of this in production:
- Replace `JWT_SECRET` and `SERVICE_API_KEY` with strong, unique values kept out of version control.
- Enforce HTTPS between the PHP and Node containers if they ever cross a public network.
- Add rate limiting / input validation hardening on the Node API.
