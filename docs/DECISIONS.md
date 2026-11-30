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

9. **Scope: implemented Phase 1 hardening + documentation first, then started Phase 2
   module-by-module rather than attempting all 21 product modules at once.**
   The product brief describes a platform large enough to need its own team and multiple
   months. The user explicitly asked to keep going against the brief rather than stop at
   documentation, so the approach became: pick the next highest-value, independently
   verifiable module, build it fully (schema + API + UI, not scaffolding), verify it live,
   then move to the next one — per the brief's own "deliver the highest quality runnable
   core first ... in dependency order" instruction. First increment: Projects (P03) +
   Kanban board (P11), since both build directly on the existing `tasks` table with no
   new auth model or infra required. Each further module should follow the same pattern:
   real working code, manually verified, documented honestly, rather than a large batch
   of unverified module scaffolding across P01-P21 at once.

10. **Projects visibility: all authenticated users can see all projects; only admins can
    create them.**
    The brief doesn't specify project-level ACLs for the assessment's simple two-role
    model, and the existing task-level ownership rule (a user only sees/edits their own
    tasks) is unaffected — a project is just a label tasks can be grouped under, not a new
    permission boundary. If/when P02 (teams/workspaces) is built, project visibility
    should move to membership-based scoping instead of "every user sees every project."

11. **Kanban drag-and-drop writes through the same `PUT /api/tasks` endpoint + version
    check used by the Edit form, not a separate endpoint.**
    Avoids a second code path for "change a task's status" with its own validation/
    concurrency logic to keep in sync with the first. The tradeoff: a drag that loses the
    version race gets the same generic 409 message as a form edit conflict, not a
    Kanban-specific one; acceptable for this scope.

12. **UI library: Bootstrap 5, not Tailwind CSS.**
    The brief's mandatory stack names Tailwind; the user explicitly asked for "better UI,
    bootstrap and all" in this session. Bootstrap was used instead since that was the
    direct, explicit instruction overriding the brief's default on this one point — same
    pattern as decision 1 (an explicit, reasoned deviation, not a silent one). Swapping to
    Tailwind later would mean re-authoring every page's classes; noted as a known
    inconsistency with the brief, not hidden.
