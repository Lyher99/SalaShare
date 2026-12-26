# SalaShare implementation backlog

> **For agents:** Use Superpowers' executing-plans workflow to take one task through implementation and verification at a time. Read the [project structure skill](../../../.agents/skills/salashare-project-structure/SKILL.md) before adding files and use UI UX Pro Max for interface work.

**Goal** — Teachers share course materials and students browse, preview, and download them on the university network.

**Architecture** — Laravel serves Blade pages and enforces access and material visibility. MySQL stores academic and material records, Redis backs the queue, and Nginx serves authorized files from a shared private volume.

**Stack** — Laravel 13, PHP 8.5, Blade, Alpine.js, Tailwind CSS, MySQL 8.4, Redis 7, Nginx, and Docker Compose.

**Specification** — [SalaShare Plan](../../../SalaShare%20Plan.md).

## Starting point and decisions

The local application now runs on Docker Compose and uses live MySQL catalog, staff, and material records. A development catalog is loaded for UI review. The installation's real academic year and staff assignments can be configured from the administrator workspace.

**Release gates still open** — Campus LAN hostname and HTTPS, actual phone and network acceptance, production storage and backup policy, and a real Telegram chat if enabled. The [LAN runbook](../../lan-operations.md) covers deployment and restore.

| Decision | Draft assumption or dependency |
| --- | --- |
| One university or many | Use one university as specified. Decide before task 03 if a school level is needed. |
| Student landing page | Show all faculties initially. Task 13 adds a remembered major and year with a reset option. |
| Upload approval | Draft assumes valid scoped uploads appear once ready. Decide before task 07 whether an admin approval state is required. |
| Video downloads | Draft assumes visible videos can be viewed and downloaded, consistent with the plan's general download permission. Decide before task 09 if specific videos need view-only access. |
| Upload and backup storage | Use the proposed 50 MB document and 500 MB video limits as configurable development defaults. Confirm server capacity, backup location, retention, and restore ownership before the LAN release. |
| HTTPS | Decide the LAN hostname and certificate approach before enabling the PWA. |

Use English and Khmer, bundled Roboto and Kantumruy Pro, a full-width muted glass layout, a pinned desktop sidebar, and compact mobile navigation. Reuse `<x-select-dropdown>` for every single-choice dropdown. Preserve keyboard access, a visible focus indicator, and a solid fallback for reduced transparency. Students browse without an account. An admin manages staff accounts.

## Phase 1 — Core release

### 01 — Start Laravel with Docker Compose

**Start here.** Proposed files are `compose.yaml`, a PHP-FPM `Dockerfile`, Nginx configuration under `docker/nginx/`, and `.env.example`.

- [x] Add Nginx, app, queue, scheduler, MySQL, and Redis services. Use the app image for all three PHP services and run Composer and Artisan in the app container.
- [x] Configure persistent MySQL and private upload volumes, service readiness, a configurable host port that defaults to 8000, and a shared read-only upload mount for Nginx.
- [x] Verify `docker compose config -q`, start the stack, migrate a fresh MySQL database, check the homepage and health endpoint, and recreate the containers to verify persistence.

**Verified** — The Compose preview returned HTTP 200 for the homepage, health endpoint, and a built asset. Fresh MySQL migrations ran, a Redis job executed, and database, Redis, and private upload data survived container recreation. Both scaffold tests passed inside the app container. The local stack is bound to port 8002 because port 8000 is occupied.

### 02 — Extract the shared Blade layout

**Depends on 01.** Work in `resources/views/layouts/`, `resources/views/components/`, `resources/css/app.css`, and `lang/{en,km}/`.

- [x] Extract the preview shell into a layout for public and staff pages. Move shared UI copy into Laravel language files and keep the current locale and theme choices across pages.
- [x] Verify the homepage, keyboard navigation, and custom dropdowns in Chrome at phone, tablet, and desktop widths in English and Khmer and in both themes.

### 03 — Model and manage the academic catalog

**Depends on 01.** Use `database/migrations/`, `app/Models/`, and an academic catalog feature test.

- [x] Add faculties, majors, subjects, academic years, and the `major_subject` placement with year and semester. Define foreign keys and uniqueness for exact placements.
- [x] Seed a representative development catalog with a subject shared by two majors. Verify both paths resolve to the same subject and duplicate placements are rejected.

### 04 — Staff sign-in and admin management

**Depends on 02 and 03.** Use auth and admin controllers, form requests, policies, and Blade views.

- [x] Add admin and teacher roles and active status to users. Add login and logout, rate-limit login, enforce account status on staff requests, and provide a way to create the first admin without a default password.
- [x] Add admin pages for staff accounts, faculties, majors, subjects, and catalog placements. Use the shared dropdown component and handle attempts to remove records still in use.
- [x] Verify unauthenticated and inactive staff cannot access staff actions, teachers cannot access admin actions, and public browsing works without login.

### 05 — Teacher assignments and authorization

**Depends on 03 and 04.** Use `app/Models/TeacherAssignment.php`, policies, an assignment management screen, and authorization tests.

- [x] Let admins assign several faculty, major, or subject scopes per teacher for an academic year. Resolve assignments against the current year and handle subjects shared by multiple majors.
- [x] Verify that teachers can upload only within an assigned scope, edit or delete only their own materials, and view the public library. Verify that admins can manage all materials.

### 06 — Live student browsing and subject pages

**Depends on 02 and 03.** Add public catalog routes, controllers, and views under `resources/views/student/`.

- [x] Replace sample catalog cards with Faculty → Major → Year → Semester → Subject browsing. Build the subject page with teacher filters and week groups. Wire latest uploads when the materials query from task 07 is available.
- [x] Verify a visitor can browse without login and reach a shared subject through either major. Verify empty catalogs and empty filters show useful messages.

### 07 — Materials and the document upload workflow

**Depends on 05 and 06.** Use a material migration and model, a visibility query, upload requests, staff controllers, and a private disk in `config/filesystems.php`.

- [x] Add material records with uploader, subject, week, type, size, path or external URL as appropriate, status, and optional year restriction. Provide teacher upload, edit, hide, and delete screens plus admin oversight.
- [x] Enforce file type and configurable size limits for PDF, DOCX, PPTX, XLSX, ZIP, JPG, and PNG. Preserve original Khmer filenames for display and generate private storage names. Keep failed uploads from leaving visible records or orphaned files.
- [x] Supply published materials to the student subject and latest-upload views. Verify owner and admin permissions, rejected spoofed types, hidden material exclusion, and storage failure recovery.

### 08 — Authorized downloads

**Depends on 07.** Use a public material delivery controller, the shared visibility query, and an internal Nginx location.

- [x] Authorize delivery in Laravel, then let Nginx send the private file using `X-Accel-Redirect`. Preserve the original download filename and apply the same visibility rules to direct requests.
- [x] In local Compose, download a teacher-uploaded PDF in Chrome at phone width. Repeat on a physical phone on the target LAN before release. Verify direct requests to hidden, missing, and private path URLs do not deliver content.

### 09 — Chunked video uploads and delivery

**Depends on 07 and 08.** Use upload session endpoints, private temporary storage, a queued processing job, and the existing material workflow.

- [x] Add MP4 upload sessions that bind a teacher to their own upload and validate scope, total size, final file type, and retry behavior. Clean up expired sessions and publish only after successful processing.
- [x] Verify interrupted uploads resume, duplicate chunks and completion retries do not duplicate the material, and an unauthorized teacher cannot complete another teacher's upload. Check delivery and byte-range requests against the chosen video access rules.

### 10 — Academic year rollover

**Depends on 05 and 07.** Use an admin action, an academic-year transaction, and rollover feature tests.

- [x] Add the admin rollover action. Copy assignments once, switch the current year atomically, and allow the admin to adjust the copied assignments.
- [x] Verify repeated submissions do not create duplicate assignments or multiple current years. Verify shared materials stay visible and previous year-only materials disappear from both listings and direct delivery.

### 11 — Core release and LAN operations

**Depends on 01–10.** Record readiness and restore steps in a deployment runbook.

- [x] Finish admin dashboard, storage usage, and settings navigation. Confirm local Nginx/PHP request limits, Laravel file limits, worker health, and persistent volumes.
- [ ] Confirm LAN-only access and HTTPS on the target host with the actual storage and backup policy.
- [x] Rehearse MySQL and private upload backup and restore into a separate Compose stack. Verify the restored PDF, hidden historical PDF, and video range response.
- [ ] Confirm production backup retention, destination, and restore owner.
- [x] Run the core acceptance scenario end to end in an isolated local Compose project. A teacher uploads a PDF, a student downloads it on a phone, a second teacher cannot delete it, and it remains available after a rollover without re-uploading.
- [ ] Repeat the guest access and download check from an actual phone on the target LAN.

## Phase 2 — Student experience

### 12 — Search and filters

**Depends on 06–08.** Add a searchable public material query and a results view.

- [x] Search published catalog and material records by relevant titles and codes. Add supported academic, teacher, and file-type filters, pagination, and shareable query parameters.
- [x] Verify English and Khmer queries, an empty result, combined filters, paging, and exclusion of hidden and out-of-year materials.

### 13 — Remember student browsing preferences

**Depends on 06 and 12.** Use Alpine and browser storage in the student UI.

- [x] Remember the chosen major and year and offer a clear reset. Allow a shared URL to take precedence over stored defaults.
- [x] Verify preferences survive reload, invalid or deleted selections fall back to the catalog, and resetting clears the saved values.

### 14 — In-browser PDF preview and video player

**Depends on 08 and 09.** Use shared authorized file delivery and Blade preview views.

- [x] Add PDF preview and MP4 playback with a useful fallback for unsupported devices. Respect the video download decision and apply material visibility checks to previews and media ranges.
- [x] Verify PDF preview on desktop and phone, video seeking, fallback behavior, and denial after a material is hidden.

## Phase 3 — Optional extensions

### 15 — Telegram alerts

**Depends on 07 and 11.** Add admin settings, encrypted token storage, chat routing, and a queue job.

- [x] Default Telegram to off. Let admins set a token that stays masked after saving, configure chat IDs by major or subject, and send a test message.
- [x] Verify disabled alerts, routing, and a simulated Telegram delivery. Verify the token stays out of rendered responses and transport errors. Keep live delivery disabled until an authorized bot and chat are available.

### 16 — Download statistics

**Depends on 08.** Add the download log migration and an admin report.

- [x] Record authorized download requests using a documented counting rule. Keep preview and media range requests from inflating dashboard counts.
- [x] Verify unauthorized requests are excluded and seeded records aggregate correctly by material and date.

### 17 — Installable web app

**Depends on 11 and a working LAN HTTPS setup.** Add an application manifest, icons, and a minimal service worker.

- [x] Verify Chrome installability on localhost and the offline fallback at phone width. Cache only the public offline page and app icons.
- [ ] Verify installation on an actual phone against the target LAN HTTPS hostname.
