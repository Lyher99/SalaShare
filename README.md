# SalaShare

Bilingual (**English & Khmer**) university study-material portal built with **Laravel 13**, **Blade**, **Alpine.js**, **Tailwind CSS v4**, **MySQL 8.4**, **Redis 7**, and **S3-compatible storage (MinIO / AWS S3 / R2)**.

Students can browse, preview, and download lecture slides, notes, images, videos, and teacher announcements with **no account required**. Staff and administrators manage the catalog, teacher assignments, uploads, Telegram alerts, and audit logs from a role-scoped workspace.

---

## Features

### Student Library (Public)
- Browse by **Faculty → Major → Year → Semester → Subject** with breadcrumbs and remembered major/year preferences
- Dedicated pages for **Overview** (`/`), **Browse subjects** (`/browse`), and **Latest uploads** (`/uploads`)
- Search and filter by **teacher** and **file type** (`PDF`, `MP4`, `JPG`, `PNG`, `ZIP`, `TEXT`) with auto-applied filters and removable filter chips
- Compact centered preview viewer (`/materials/{id}`) supporting **MP4 streaming (HTTP Range `206`)**, **PDF**, and **images**, plus text-only posts
- Mobile-first UI with a fixed **bottom navigation bar**, stacked cards, full-width actions, **Dark / Light** theme, and **English / Khmer** switching

### Staff & Admin Workspace (`/staff`)
> The staff login page (`/staff/login`) is intentionally hidden from the public student sidebar.

| Role | Capabilities |
| --- | --- |
| **University Admin** | Dashboard (`/staff`), Faculties, Majors, Subjects (auto `SUB-NNN` codes & multi-major placements), Subject Placements, Staff Accounts (password generator & copy), Teacher Assignments, Materials, Telegram Alerts, read-only Activity Log (`/admin/activity`), Permissions Guide (`/staff/permissions`) |
| **Faculty Admin (Vice Dean)** | Manage local Faculty Staff, teachers, and teacher assignments across one or more assigned faculties |
| **Faculty Staff** | Manage local teachers and teacher assignments within their assigned faculty |
| **Teacher** | Upload files, chunked MP4 videos (queued `ffprobe` validation), or text-only posts; publish/hide toggle; download stats |

### Platform & Security
- **DataTables & Modals:** Auto-applied server-side search, `<x-select-dropdown>` filters, sortable columns, custom pagination, `...` row action menus, `<x-modal>` create/edit forms, and a global confirmation modal for destructive actions
- **Mobile DataTable Cards:** Automatically render as stacked cards with `#N` row badges, pinned `...` actions, and `data-label` prefixes on `<= 640px` (while keeping comparison grids like `/staff/permissions` horizontally scrollable via `.matrix-table`)
- **Activity Log:** Append-only audit log recording auth, catalog, assignment, material, and settings actions with recursive secret redaction
- **S3 / MinIO Storage:** Switch between local disk, bundled Docker MinIO, AWS S3, or Cloudflare R2 using `.env` variables only (`SALASHARE_MATERIALS_DISK`)

---

## Tech Stack

- **Backend:** PHP 8.5, Laravel 13, MySQL 8.4, Redis 7, Queue Worker, Scheduler, FFmpeg / FFprobe
- **Frontend:** Blade, Alpine.js, Tailwind CSS v4, Vite, local `Roboto` & `Kantumruy Pro` fonts
- **Storage:** Flysystem Local & AWS S3 v3 (`MinIO` bundled in Docker)
- **Testing & Style:** PHPUnit, Laravel Pint

---

## Quick Start (Docker Compose)

1. Copy the Docker environment template and configure your values (database, MinIO/S3 credentials, and admin account):
   ```bash
   cp .env.docker.example .env.docker
   ```
2. Start the stack with live-edit bind mounts (`compose.dev.yaml`):
   ```bash
   docker compose --env-file .env.docker -f compose.yaml -f compose.dev.yaml up -d --build
   ```
3. Run database migrations and seed the initial admin account:
   ```bash
   docker compose --env-file .env.docker exec app php artisan migrate --force
   docker compose --env-file .env.docker exec app php artisan db:seed --class=AdminUserSeeder
   ```
4. Access the services:
   - **App:** `http://127.0.0.1:8002`
   - **Staff Login:** `http://127.0.0.1:8002/staff/login`
   - **MinIO Console:** `http://127.0.0.1:9001`

### Switching to Public S3 (AWS S3 / Cloudflare R2)

Update these values in `.env.docker` (or `.env`) — no code changes required:

```env
SALASHARE_MATERIALS_DISK=s3
AWS_ACCESS_KEY_ID=your-key
AWS_SECRET_ACCESS_KEY=your-secret
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=your-bucket
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false
```

---

## Common Commands

```bash
# Build frontend assets (CSS / JS)
npm run build

# Run the test suite
php artisan test --compact

# Format modified PHP files
vendor/bin/pint --dirty --format agent

# List registered routes
php artisan route:list
```

---

## Project Structure

```text
app/Http/Controllers/   Student, staff, and admin controllers
app/Jobs/               Queued video processing & Telegram jobs
app/Models/             Eloquent models & visibility scopes
app/Services/           ActivityLogger, MaterialStorage, TeacherScope, FacultyStaffAccess
database/migrations/    Schema migrations
database/seeders/       AdminUserSeeder & CatalogDemoSeeder
lang/                   English (en) & Khmer (km) translations
resources/css/app.css   Tailwind v4, themes, DataTables, mobile card layout
resources/views/        student/, staff/, admin/, auth/, components/, layouts/
tests/Feature/          HTTP, authorization, storage, and workflow tests
```

For contributor and agent guidelines, see [AGENTS.md](AGENTS.md) and [SalaShare Plan.md](SalaShare%20Plan.md).

---

## Security

Never commit `.env`, `.env.docker`, credentials, or private keys. Configure `SALASHARE_ADMIN_EMAIL`, `SALASHARE_ADMIN_PASSWORD`, Telegram bot tokens, and S3 keys strictly through environment variables or the admin settings UI.
