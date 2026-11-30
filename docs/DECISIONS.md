# Decisions

Each entry: what the brief asked for, what was actually done, and why.

1. **Auth transport: JWT bearer, not session cookie + CSRF.**
   The brief's default is session-based auth for a same-origin app, but explicitly permits
   keeping an existing JWT architecture if one is already built. This repo had a working
   JWT implementation before the brief arrived; rebuilding it as cookie sessions would be a
   large, risky rewrite (every endpoint's auth check, the React Axios interceptor, CORS
   credentials handling) for no functional gain at this scope. Kept JWT; documented the gap
   (no refresh-token rotation, no revocation) in SECURITY.md rather than silently ignoring it.

2. **Backend: plain PHP, not Laravel.**
   The brief prefers an existing compatible framework or Laravel for greenfield. This repo
   is plain PHP (front-controller scripts). Rewriting onto Laravel now would touch every
   file for no immediate assessment benefit. Accepted as technical debt — flagged in
   ARCHITECTURE.md as something to revisit before Phase 3+.

3. **Schema: `users.role` ENUM, not a separate `roles` table.**
   The brief asks for `roles.id -> users.role_id`. With exactly two fixed roles
   (`admin`/`user`), an ENUM is simpler and DB-enforced. Noted as a deviation; would become
   worth normalizing if roles become user-configurable (not currently a requirement).

4. **Migrations: a single `init.sql`, not a migration tool.**
   Sufficient for a from-scratch seed; genuinely insufficient for iterative schema
   evolution across the brief's later phases. Called out explicitly as debt in
   ARCHITECTURE.md rather than pretending it's a migration system.

5. **Status codes: added `422` for validation errors, kept `400` for malformed JSON only.**
   Previously both used `400`. This pass split them per the brief's contract. `409` was
   added for optimistic-concurrency conflicts (see below). `429` (rate limiting) was
   **not** added — it needs infrastructure (Redis/token bucket) this stack doesn't have;
   documented as a gap, not implemented as a no-op.

6. **Optimistic concurrency: added `tasks.version`.**
   `PUT /api/tasks/index.php?id=` now requires the client to send the `version` it last
   read; a mismatch returns `409 Conflict` instead of silently overwriting a concurrent
   edit. The React form was updated to round-trip this field.

7. **AI feature: Claude with a heuristic fallback, not Gemini, not both.**
   The brief allows either provider. Implemented a real Claude Messages API call path,
   gated behind `ANTHROPIC_API_KEY`; without a key, a deterministic keyword heuristic
   produces the same response shape so the feature is demoable without live credentials.
   The Claude code path itself was **not exercised** in this session (no key available) —
   only the heuristic path was tested. This is recorded as an open verification gap, not
   claimed as tested.

8. **No cloud deployment attempted.**
   The brief requires explicit approval, authorized credentials, and budget before any
   cloud spend; none of those were available or requested in this session, so A6/Phase 6
   cloud items are honestly marked "not started," not faked.

9. **Scope: implemented Phase 1 hardening + documentation, did not attempt Phases 2-6
   product modules (P01-P21 besides a thin P04 slice).**
   The product brief describes a platform large enough to need its own team and multiple
   months. Given the session's actual scope, the highest-integrity choice was to hole the
   existing, already-verified assessment submission, document honestly against the full
   brief's checklist, and explicitly recommend a next-increment path (see
   IMPLEMENTATION_PLAN.md) rather than generate a large volume of unverified module
   scaffolding that would misrepresent progress.
