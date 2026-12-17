# ITDB UI refresh and code review

This branch introduces an additive, responsive visual refresh **without changing the SQLite schema, route query parameters, or existing inventory workflows**. It is an initial interface pass, **not** a completed security modernization. Keep the installation behind trusted network access and test against a backup before deployment.

## Changes
- Adds `css/modern.css`, loaded last after existing styles; legacy CSS and jQuery remain intact.
- Refreshes navigation, typography, cards, forms and tables, provides narrow-screen layouts and visible keyboard focus.
- Preserves current icons, translations, forms, reports, printing, inventory pages, and links.

## Confirmed code review findings (2026-12-17)
1. **Critical — request variable injection:** `init.php` copies every `$_REQUEST` key into a variable via `foreach($_REQUEST as $k => $v) { ${$k} = $v; }`. Replace with explicitly validated per-route inputs; thoroughly test routes.
2. **Critical — SQL injection risk:** `php/edititem.php` interpolates GET values such as `delid` and `cloneid` and builds UPDATE assignments from POST values; `functions.php` uses dynamic SQL and `init.php` interpolates usernames. HTML escaping does not replace parameterized SQL. Migrate each path to PDO prepared statements and strict input validation.
3. **High — cookie authentication:** `init.php` uses `mt_rand()` as the persistent login token, stores it directly in SQLite, and creates cookies without explicit Secure/HttpOnly/SameSite flags. Plan a session rewrite using `random_bytes()`, token hashing, expiration and cookie flags.
4. **High — CSRF and unsafe GET mutations:** `php/edititem.php` accepts deletion/clone actions via GET. Move writes to POST with CSRF protection and authorization checks.
5. **High — obsolete dependencies:** `php/header.php` loads jQuery 1.6.1 and jQuery UI 1.8.12; legacy TableTools uses SWF. Modernize and test plugin compatibility separately.
6. **High — runtime compatibility:** `init.php` calls removed `get_magic_quotes_gpc()`, and `gettar.php` calls removed `ereg()`. Audit for other removed PHP APIs before using PHP 8+.
7. **High — web-exposed data:** `conf.php` points SQLite to `data/itdb.db` under the application tree; confirm NGINX/Apache denies direct requests to databases, uploads and scripts that should not be executable. `data/.htaccess` does not protect NGINX installations.
8. **Medium — database error handling:** `functions.php::opendb` returns before `setAttribute()`; various queries print SQL and backtraces to users. Set PDO error mode and log detailed errors server-side.
9. **Medium — output escaping:** `php/listitems.php` writes record values directly into HTML. Use context-appropriate `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` when rendering values.
10. **Medium — scalability:** `php/listitems.php` loads entire lookup tables and asset results into memory and uses client-side DataTables. Introduce server-side paging/search when needed.

## Test checklist before merging
- Back up `data/itdb.db` and `data/files/` and restore to a staging copy.
- Open all list, create, edit, delete-confirmation, export, upload, history, report and settings flows.
- Test at 375px, 768px and desktop widths, plus printed labels/reports.
- Test with existing translations and long asset names; check date picker, validation and jQuery UI dialogs.
- Verify Apache and NGINX deny direct database downloads, while authenticated backup still works.
- Use staging authentication and non-production data for security refactors.

## Follow-up
Handle the security items as small, separately reviewed changes after the additive UI refresh. Avoid replacing the application wholesale until there is test coverage for data migrations and business rules.

## Phase 2 — read-only dashboard (2026-12-17)
- `index.php` now uses `php/dashboard.php` as its default authenticated home view; the former `php/home.php` remains in the repository for rollback.
- Counts use fixed, hard-coded SQLite table names: `items`, `software`, `locations`, `racks`, `contracts`, `invoices`. Database query errors are logged and display an em dash instead of fabricated counts.
- All dashboard links preserve existing `?action=...` routes and no new write operations are introduced.
- `.github/workflows/php-syntax.yml` lints changed PHP files in GitHub Actions. This is a syntax-only check, **not** functional, browser, or security testing.
- Dashboard descriptions are currently English; translations and permission-aware shortcuts should be added in a later pass.
- Rollback: revert the default route to `php/home.php` and remove the added dashboard CSS. No database restoration is necessary for the dashboard-only changes.

**Do not deploy before checking** actual counts, role permissions, all navigation targets, responsive behavior, and the PHP version used by the installed server. Existing application security findings remain unresolved.
