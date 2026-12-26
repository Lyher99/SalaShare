---
name: salashare-project-structure
description: Locate, place, or review files in SalaShare. Use when onboarding to the repository, adding or moving application files, tracing a feature, or reviewing how a change fits the project structure.
---

# SalaShare project structure

Read [SalaShare Plan.md](../../../SalaShare%20Plan.md) for the product scope. Check the current routes and files before assuming a planned feature exists.

## Where to start

| Area | Location and responsibility |
| --- | --- |
| Student library | `routes/web.php` maps public browsing and search to `LibraryController`. The overview is `resources/views/welcome.blade.php`. Browse Subjects and Latest Uploads use dedicated `/browse` and `/uploads` pages. Browse via separate faculty, major, year, and subject pages with breadcrumbs. Show all subjects for the selected year, grouped by semester. Redirect legacy semester URLs to their section on the year page. Read the year count from the major’s program length. New majors default to four years and every year defaults to two semesters. Keep empty terms visible. Preserve existing placements when changing program lengths. Subject and preview templates are in `resources/views/student/`. |
| Staff and admin | Staff sign-in is handled by `StaffSessionController`. Staff materials, admin screens, and the shared shell live in `resources/views/staff/`, `resources/views/admin/`, and `resources/views/layouts/`. |
| Frontend assets | `resources/css/app.css` owns Tailwind, local fonts, theme colors, and responsive layout. `resources/js/app.js` starts Alpine. `vite.config.js` declares both inputs. |
| HTTP and application code | `app/Http/Controllers/` holds controllers. Place Form Requests in `app/Http/Requests/` and policies in `app/Policies/` when implemented. |
| Data | `app/Models/` holds Eloquent models. Use `database/migrations/` for schema, `database/factories/` for test records, and `database/seeders/` for deliberate seed data. |
| Background processing | `routes/console.php` is the console entry point. Place queued jobs in `app/Jobs/` when implemented. |
| Tests | `tests/Feature/` covers HTTP and application behavior. `tests/Unit/` covers isolated logic. |
| Containers | `compose.yaml` defines services and volumes. `Dockerfile` builds the PHP and Nginx images, and `docker/nginx/default.conf` owns HTTP routing and the private upload mount. |
| Configuration and files | `config/` holds shared application settings. `.env.example` documents environment variables. Laravel runtime files belong under `storage/`. `public/` is the web root. |

The application queries the live database for catalog, assignments, and materials. `CatalogDemoSeeder` is for development data. `AdminUserSeeder` creates the local/testing admin account idempotently via `SALASHARE_ADMIN_*` env vars (skips empty password in production). `TeacherScope` owns upload permission and `Material::visible()` owns public material visibility. Keep public lists, previews, video ranges, and downloads aligned with that query. `FacultyStaffAccess` owns delegated staff and assignment scope. A Faculty Admin manages local Faculty Staff and teachers. Faculty Staff manage local teachers. Keep university-wide settings and role delegation behind the university admin gate.

## Navigation, staff isolation, and security

- Hide the guest login link from the public student sidebar (`/staff/login` remains directly accessible by URL).
- On `/staff`, `/staff/*`, `/admin`, and `/admin/*`, hide student navigation links (`Overview`, `Browse subjects`, `Latest uploads`). Show role-specific staff/admin links when authenticated, or only brand + language/theme controls on `/staff/login`.
- Serve the University Admin dashboard directly at `/staff` (keep `/admin` working as an alias behind `Administrator` middleware).
- Record every state-changing auth, staff, catalog, assignment, academic-year, and settings action with `ActivityLogger` (`app/Services/ActivityLogger.php`). Never log passwords, bot tokens, or secrets; keep `/admin/activity` strictly read-only for University Admins.
- Use `MaterialStorage::disk()` for published materials (configured via `SALASHARE_MATERIALS_DISK`, supporting `local` and S3/MinIO with no hardcoded provider details). Keep in-progress chunked video staging on `local`, and normalize empty `AWS_ENDPOINT`/`AWS_URL` to `null` so switching S3 providers requires only `.env` changes.

## DataTables and modals (admin and staff screens)

- Render every admin and staff list with `<x-data-table>` (`resources/views/components/data-table.blade.php`) and `<x-sort-th>` (`resources/views/components/sort-th.blade.php`).
- Include auto-applied server-side search (`q`, debounced on input), `<x-select-dropdown>` filter selects (auto-submit on `select-changed`), auto-submit date filters, rows-per-page selector (`10`, `25`, `50`, `100`), removable active filter chips with `×` close links, entry range summary, and pagination. Do not require a manual Apply button.
- Always validate `sort`, `dir` (`asc`/`desc`), and `per_page` (`10,25,50,100`) against explicit allow-lists before passing them to Eloquent `orderBy()`.
- Put create, edit, and view forms inside `<x-modal>` (`resources/views/components/modal.blade.php`) so the DataTable remains front-and-center. Trigger modals from header buttons or edit links, auto-open on `$editing` or validation errors, pass `:close-url` for URL-backed edit routes, and support Escape / backdrop click / close button in both dark and light themes.
- Require explicit confirmation before every destructive or critical action (all `DELETE` forms, assignment chip removals, and irreversible changes) using the global custom confirmation modal (`$dispatch('confirm-action', { form: $el, message: ... })`) — never native browser `confirm()` popups.
- Automatically render DataTables as stacked cards on mobile (`<= 640px`) via `.data-table:not(.matrix-table)` in `resources/css/app.css`, pinning row `...` actions to the top-right corner and formatting row numbers as `#N`. Opt out comparison matrices (such as `staff/permissions.blade.php`) with `.matrix-table`. Add `data-label` attributes on numeric or ambiguous cells (`Status`, `File size`, `Downloads`, `Chat ID`, `IP address`, `Program years`) so mobile cards label them cleanly.
- Use rounded-rectangle tags (`border-radius: .65rem`) on `.assignment-chip` instead of `999px` pills so multi-line faculty/major labels never deform into ovals on narrow screens.

## Mobile layout and navigation

- Keep the fixed `.bottom-nav` visible on mobile (`<= 640px`) with concise, non-truncating role-specific labels (`Admin`, `Subjects`, `Assign`, `Files`, `Logs` for admins; `Staff`, `Assign`, `Guide` for faculty managers; `Overview`, `Browse subjects`, `Latest uploads` for students).
- Include the `.mobile-only-control` Sign out icon button in `.sidebar-controls` for authenticated staff/admin users because `.sidebar-nav` is hidden on mobile.
- Stack material row actions (`Preview`, `Download`) full-width below the icon and text on mobile (`resources/views/components/material-row.blade.php`), keeping them right-aligned on `sm:` and up.
- Keep `@media (max-width: 640px)` overrides for `.datatable-filters`, `.datatable-search`, `.ss-page-btn`, and DataTable cards after the base rules in `resources/css/app.css` so CSS cascade preserves the 2-column mobile filter grid and `>= 42px` pagination touch targets.

## Place new files

- Follow the nearest existing Laravel convention. Create directories when the first feature needs them.
- Keep shared Blade UI under `resources/views/components/` when extracted. Group new student, teacher, and admin screens by audience under `resources/views/` when there are enough screens to benefit from grouping.
- Put server-side authorization in policies and enforce it at the HTTP entry point. Store uploaded materials on the private Laravel disk from the plan and deliver them through the visibility check.
- Edit the source assets under `resources/`. Treat `public/build/`, `node_modules/`, and `vendor/` as generated or installed output.
- Keep environment secrets in local environment configuration. Record new variable names and safe defaults in `.env.example`.
- Update the map above when a change introduces a durable entry point or moves ownership of a feature.

## Work and review

1. For feature work or debugging, use Superpowers when available. Trace the current entry point and agree on what the change should do. Review against that scope and collect fresh verification before declaring completion.
2. For UI work, use UI UX Pro Max when available. Preserve the approved full-width layout, pinned desktop sidebar, compact phone navigation, black default theme with a remembered light-mode choice, and local Roboto and Kantumruy Pro fonts. Faculty cards use the shared `<x-faculty-icon>` component with a neutral fallback for new faculties. Check keyboard focus, search feedback, and the rendered layout in both themes at phone and desktop widths.
3. Review changes from route to controller or view, then follow permissions, data, and assets as applicable. Check whether the change belongs in the current phase of the plan.
4. Use `php artisan route:list` to confirm changed entry points, `php artisan test` for Laravel changes, and `npm run build` for frontend changes. Record the checks you actually ran and any gaps.

## Select dropdowns

Use `<x-select-dropdown>` for every single-choice dropdown, including filters and form fields. The shared template is in `resources/views/components/select-dropdown.blade.php`. Its Alpine behavior lives in `resources/js/select-dropdown.js` and its styles live in `resources/css/app.css`.

Pass a non-empty `:options` array with a unique string `value`, an English `label`, and a Khmer `labelKm` for each option. Supply `label` and `label-km` for the field, bind the chosen value with `x-model`, and pass `name` when a form needs to submit the value. Render the component inside an Alpine scope with a `km` boolean for the current language. Validate submitted values on the server.

Update the shared component when dropdown behavior needs to change across pages. In review, verify mouse and touch selection, keyboard arrows and Home/End, Enter or Space to select, Escape or outside click to close, visible focus, and readable menus in both themes. Check that the selected value still filters the list or submits with the form.
