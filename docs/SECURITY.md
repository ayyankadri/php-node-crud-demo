# Security

## Implemented

- Passwords hashed with PHP's `password_hash` (bcrypt), verified with `password_verify`.
  Never stored or logged in plaintext.
- All SQL goes through PDO prepared statements with bound parameters — no string-built
  SQL anywhere in `php-api/`.
- JWT (HS256, hand-rolled, `php-api/includes/jwt.php`) signed and verified with a secret
  from the environment (`JWT_SECRET`), never committed; `.env` is gitignored.
- Row-level authorization: `assert_can_access()` in `api/tasks/index.php` rejects (403)
  any user acting on a task they don't own, unless they're `admin`. Admin-only endpoints
  (`api/tasks/stats.php`, `api/sprints/index.php` POST) call `require_role(['admin'])`.
- Registration always creates a plain `user` role; there is no client-controlled path to
  self-assign `admin`.
- Generic error responses: PHP exceptions are caught by a global handler
  (`includes/cors.php`) and returned as `{"error": "Internal server error"}` with a 500,
  never a raw stack trace, and logged server-side via `error_log` instead.
- `ANTHROPIC_API_KEY` (optional, for the AI feature) is read server-side only; it is never
  sent to or exposed in the React bundle.

## Known gaps (not implemented — listed honestly, not silently skipped)

- **CORS is wildcarded** (`Access-Control-Allow-Origin: *` in `includes/cors.php`) for
  local-demo convenience. This is not acceptable for a real deployment and should become
  an explicit origin allowlist.
- **No CSRF protection** — moot for a pure JWT-bearer API called from JS (not
  cookie-based), but would matter immediately if auth moves to cookies per the brief's
  preferred model.
- **No rate limiting** on login/register — brute-force and credential-stuffing are
  possible. Would need Redis or a DB-backed token bucket to add this properly.
- **No MFA, no SSO/OIDC.**
- **No audit log** of admin actions (user/task deletes, role changes).
- **No file upload surface** in this codebase, so no file-type/malware-scanning concern
  yet — but will need one before any P13 (collaboration/attachments) work.
- **No automated security test suite** (IDOR/BOLA, SQLi, XSS, CSRF, SSRF) — only the
  manual cross-user 403 check done in this session (see TEST_REPORT.md).
- Plaintext DB/JWT secrets in `.env`/`.env.example` default values (`root`, placeholder
  JWT secret) — acceptable for local dev only, called out explicitly in README; must be
  replaced before any non-local use.

## Threat model note on JWT choice

Tokens are short-lived (2 hours, `php-api/config/config.php: jwt.ttl`) but there is no
refresh-token rotation or revocation list — a stolen token remains valid until it expires.
For the assessment's scope this is an accepted, documented tradeoff; it would need to be
addressed (refresh tokens + a revocation/blacklist table) before any production use.
