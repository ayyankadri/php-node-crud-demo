# Implementation Plan

This repo started as a direct submission for the PHP/MySQL/React practical assessment
(`php-api/`, `react-app/`, `node-api/` bonus variant). A later brief
(`WORKOS_2027_CODEX_IMPLEMENTATION.md`, supplied by the user, not committed here) asks for
this to be extended into a 21-module enterprise work-management platform ("WorkOS 2027")
across 6 phases, with agents, automation, multi-tenancy, and a dozen integrations.

**Honest framing:** that brief is a multi-week-to-multi-month build for a team. This plan
records what is actually implemented against it, phase by phase, and does not claim
anything beyond what was verified in this repository.

## Phase status

| Phase | Scope (per brief) | Status |
| --- | --- | --- |
| 0 | Repo audit, docs, architecture, scaffolding | **In progress** (this doc + FEATURE_MATRIX/ARCHITECTURE/SECURITY/DECISIONS/TEST_REPORT) |
| 1 | Assessment A1-A3, React UI, migrations, auth, queries | **Mostly done** — see deviations in DECISIONS.md (plain SQL seed file instead of a migration runner; JWT retained instead of session+CSRF) |
| 2 | Docker, CI, audit/reset, advanced task engine, teams/projects, views | **Docker: done.** CI, audit log, advanced task engine (subtasks/custom fields/multi-view), teams/projects: **not started** |
| 3 | Tickets, agile, marketing, operations, collaboration, time, capacity | **Not started** |
| 4 | AI draft, knowledge, automation engine, notifications, integrations | **Partially done** — a single AI suggestion endpoint exists (priority/status suggestion from title+description); no automation engine, notifications, or integration framework |
| 5 | Agents, subagents, predictive intelligence, simulation, marketplace | **Not started** |
| 6 | Node/Postgres variant, deployment runbook, hardening, final QA | Node/Postgres variant: **done** (bonus Task 5). Cloud deployment: **not attempted**, no credentials/budget authorized |

## What this pass actually changed

1. Added this documentation ledger (Phase 0 requirement).
2. Hardened the REST contract: `422` for field-validation failures (previously `400`),
   keeping `400` only for malformed JSON; consistent error envelope
   `{"error": {"code", "message", "fields"}}`.
3. Added optimistic concurrency: a `version` integer column on `tasks`, required on
   `PUT`/`PATCH`, returning `409` on a stale write instead of silently overwriting.

## Explicit non-goals of this pass

Everything in Phases 2 (beyond Docker) through 6 in the brief — teams/projects/portfolios,
tickets, agile boards, automation builder, agent registry, multi-tenant SaaS, SSO/MFA,
marketplace, predictive intelligence, cloud deployment — is **not implemented**. Treat
`FEATURE_MATRIX.md` as the source of truth for per-item status, not this summary.

## Suggested next increment (not done here)

If continuing, the next highest-value, boundable slice would be: a `projects` table +
`tasks.project_id`, a Kanban board view in React (drag reorders `status`), and a minimal
audit log table (`audit_events`) recording status changes — each independently shippable
and testable, unlike the agent/automation/marketplace modules which depend on most of the
rest of the platform existing first.
