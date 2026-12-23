# Security

## Reporting a vulnerability

Please do **not** open a public issue for security problems. Report them privately through GitHub's *Security → Report a vulnerability* on this repository, or email the maintainer. Include steps to reproduce and the affected file or page.

## What is in place

- **CSRF protection:** every POST (forms, action buttons, chatbot AJAX, logout) must carry a per-session token, checked centrally in `includes/auth.php` (`csrf_enforce()`); requests without it get HTTP 419
- **No state changes over GET:** approve, reject, delete, return, renew, reserve, favourite and logout are POST-only; old links simply redirect
- **Login throttling:** 5 failed attempts for a username from one IP, or 20 from one IP, lock logins for 15 minutes (`login_attempts` table)
- **Deactivated accounts** cannot log in, and admins can disable access from *Manage Users*
- **Session cookie hardening:** `HttpOnly`, `SameSite=Lax`, and `Secure` automatically when served over HTTPS; session ID regenerated on login
- **Role checks** on every admin page; librarians cannot create or change admin/librarian accounts
- All database access uses **PDO prepared statements**
- Passwords are hashed with `password_hash()`; strong passwords are enforced at registration and account creation
- Output is escaped with `htmlspecialchars` (the `e()` helper)
- **Uploads:** type and extension checks (scripts, HTML and executables are refused), sanitised file names, and files are never served directly: `uploads/.htaccess` denies direct access and `download.php` streams them only to logged-in users
- Secrets (database password, API key) come from `config/local.php` or environment variables and are gitignored; CI fails if an OpenRouter key pattern appears in the code

## Remaining limitations

1. **No multi-factor authentication** and no password-reset-by-email flow (an admin must reset forgotten passwords by SQL or recreate the account).
2. **No audit log** of who changed what in the admin area.
3. The `.htaccess` protection for `uploads/` needs Apache with `AllowOverride All` (the Dockerfile sets this). On Nginx, deny `/uploads/` in the server config; downloads still work through `download.php`.
4. Set `display_errors = Off` in production so PHP errors are never shown to visitors.
5. The optional AI assistant sends the user's message to a third-party API (OpenRouter) when online mode is enabled.
6. The security controls are covered by `tests/smoke.sh`, but this project has not had an independent security review.

## Secrets hygiene

An API key must never be committed. If one ever is, **revoke it at the provider immediately**: deleting it from a later commit does not remove it from Git history.
