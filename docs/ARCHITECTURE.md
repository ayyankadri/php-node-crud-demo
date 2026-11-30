# Architecture

## Current stack (as implemented)

- **Backend:** PHP 8.2, plain (no framework), front-controller-per-endpoint under
  `php-api/api/`, PDO + prepared statements, hand-rolled HS256 JWT
  (`php-api/includes/jwt.php`).
- **Database:** MySQL 8, `db/init.sql` as a single seed/schema file (not a migration
  runner — see DECISIONS.md).
- **Frontend:** React 18 + Vite (JavaScript, not TypeScript — see DECISIONS.md), React
  Router, Axios, plain CSS (no Tailwind/component library).
- **Bonus variant:** Node.js/Express + PostgreSQL (`node-api/`), isolated, re-implementing
  one endpoint only, as the assessment requests.
- **Orchestration:** Docker Compose, 5 services (`mysql`, `php-api`, `react-app`,
  `postgres`, `node-api`), named volumes, `.env.example`, health checks on both databases.

## System diagram

```mermaid
flowchart TD
  U[React app :3000] -->|JSON over HTTP, JWT bearer| A[PHP API :8080]
  A --> DB[(MySQL :3307)]
  U -. bonus path, not default .-> N[Node/Express API :4000]
  N --> PG[(PostgreSQL :5433)]
```

## ER diagram (current schema)

```mermaid
erDiagram
  USERS ||--o{ TASKS : owns
  SPRINTS ||--o{ TASKS : groups
  USERS {
    int id PK
    string name
    string email UK
    string password
    enum role "admin | user"
  }
  TASKS {
    int id PK
    string title
    text description
    enum status "todo | in-progress | done"
    enum priority "low | medium | high"
    date due_date
    int user_id FK
    int sprint_id FK
    int version "optimistic concurrency"
  }
  SPRINTS {
    int id PK
    string name
    date start_date
    date end_date
  }
```

## Deviations from the brief's mandated architecture

See `DECISIONS.md` for the reasoning behind each of these:

1. **Auth:** JWT bearer tokens, not session cookies + CSRF. The brief explicitly allows
   retaining an existing JWT architecture if already in place, which was the case here.
2. **Backend framework:** plain PHP, not Laravel. Reasonable for the assessment's actual
   scope; would need revisiting before attempting Phases 3+ (too much hand-rolled
   routing/validation/middleware to scale further without a framework).
3. **Migrations:** a single `db/init.sql` seed file, not a migration tool (e.g.
   Phinx/Doctrine Migrations). Fine for a from-scratch demo; not fine for Phase 2+ schema
   evolution — flagged as technical debt.
4. **Frontend:** JavaScript + Vite, not TypeScript. No type safety on API responses.
5. **No Redis, queue, or worker process.** Nothing in the current scope needs background
   jobs; this becomes a real gap starting at Phase 4 (automation engine, AI jobs).
6. **No reverse proxy, no CI.** Docker Compose exposes each service on its own port
   directly; there's no Nginx/Traefik in front, and no GitHub Actions workflow yet.
