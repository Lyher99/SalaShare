# SalaShare — Agent Handoff

Quick operational snapshot so another coding agent can continue work immediately without re-discovering project state.

> Always read [AGENTS.md](AGENTS.md) and [.agents/skills/salashare-project-structure/SKILL.md](.agents/skills/salashare-project-structure/SKILL.md) before making changes. For full product scope, see [SalaShare Plan.md](SalaShare%20Plan.md).

---

## 1. Repository & Branch State

- **Default branch:** `main` (pushed to `origin/main`)
- **Feature branch:** `codex/salashare-implementation` (synced through `d17ea35`; `main` also includes the new `README.md` and this `HANDOFF.md`)
- **Never commit secrets:** `.env`, `.env.docker`, and `.salashare-local-admin` are gitignored. Never print secret values in logs or replies.

---

## 2. Live Docker Environment

Launched with live-edit bind mounts:

```bash
docker compose --env-file .env.docker -f compose.yaml -f compose.dev.yaml up -d
```

| Service | Details |
| --- | --- |
| `nginx` | `http://127.0.0.1:8002` (also reachable via `http://localhost:8002` — different cookie origin!) |
| `app` | PHP 8.5 / Laravel 13 (`ffmpeg` + `ffprobe` 7.1.6 installed; no `ZipArchive` or `python3`) |
| `queue` | Processes queued video jobs & Telegram alerts (`restart: unless-stopped`) |
| `scheduler` | Laravel scheduler (`restart: unless-stopped`) |
| `mysql` | MySQL 8.4 |
| `redis` | Redis 7 |
| `minio` | S3-compatible storage (`pgsty/minio:latest`, console on `http://127.0.0.1:9001`) |
| `minio-init` | Bucket initializer (`pgsty/mc:latest`) |

**Live-edit behavior:** `compose.dev.yaml` bind-mounts `app/`, `bootstrap/`, `config/`, `database/`, `lang/`, `resources/`, `routes/`, and `public/build/`.
- PHP / Blade / lang edits apply immediately on browser refresh.
- CSS / JS edits require `npm run build` (~200ms) — no Docker restart needed.
- `public/icons/` is **not** bind-mounted in `compose.dev.yaml`; new icon files require `docker cp` or an image rebuild.
- Only `Dockerfile`, `composer.json`, or `package.json` changes require rebuilding the Docker image.

---

## 3. Storage & Seeding Notes

- **Materials disk:** `SALASHARE_MATERIALS_DISK=s3` in `.env.docker` (backed by MinIO). Empty `AWS_ENDPOINT` / `AWS_URL` are normalized to `null` in `config/filesystems.php` so switching to AWS S3 / Cloudflare R2 requires `.env` changes only.
- **Video streaming:** `MaterialDeliveryController` supports HTTP Range `206 Partial Content` for S3/MinIO.
- **Admin seeder:** `AdminUserSeeder` is idempotent and reads `SALASHARE_ADMIN_EMAIL` / `SALASHARE_ADMIN_PASSWORD` from env.
- **IT Faculty test data (local DB):**
  - 3 IT teachers: `dara.it@salashare.local`, `sokha.it@salashare.local`, `vanna.it@salashare.local`
  - Sample subject **Web 1** (`/subjects/5`) includes PDF, PNG (`id=18`), JPG (`id=19`), MP4 (`id=2` and `id=20`), ZIP (`id=3`), and text-only posts (`id=7`, `id=8`).

---

## 4. Key UI & Architecture Conventions

- **Staff isolation:** Guest login link is hidden from the public student sidebar. Student nav is hidden on `/staff*` and `/admin*`. University Admin dashboard renders at `/staff` (with `/admin` as an alias).
- **Dropdowns:** Always use `<x-select-dropdown>` (never raw `<select>`).
- **Tables & Modals:** Use `<x-data-table>`, `<x-sort-th>`, `<x-modal>`, `<x-row-actions>`, custom `components.pagination`, auto-applied filters with removable `×` chips, and sequential `No` column.
- **Confirmations:** Use the global custom confirmation modal (`$dispatch('confirm-action', { form: $el, message: ... })`) — never native `confirm()`.
- **Mobile UI (`<= 640px`):**
  - DataTables auto-render as stacked cards via `.data-table:not(.matrix-table)` with `#N`, pinned `...` actions, and `data-label` prefixes. Comparison matrices (e.g., `staff/permissions.blade.php`) opt out with `.matrix-table`.
  - `.assignment-chip` uses `border-radius: .65rem` (not `999px`) so multi-line placement names stay crisp rectangles.
  - Keep `@media (max-width: 640px)` overrides at the **bottom** of `resources/css/app.css` so CSS cascade preserves the 2-column `.datatable-filters` grid and `2.65rem` pagination buttons.
  - Concise `.bottom-nav` labels + `.mobile-only-control` Sign out icon in `.sidebar-controls` for staff/admin users.
- **Security & Auditing:** Log state-changing actions with `ActivityLogger` (`app/Services/ActivityLogger.php`, recursive secret redaction). Keep `/admin/activity` strictly read-only.

---

## 5. Verification Snapshot

- `php artisan test --compact` → **38 passed, 378 assertions** (plus targeted `Subject` run: 6 passed)
- `npm run build` → clean Vite build (~200ms)
- `vendor/bin/pint --dirty --format agent` → passed
- **Live Mobile QA (`390×844`):**
  - Public student pages (`/`, `/browse`, `/subjects/5`, `/uploads`, `/materials/2`, `/materials/18`, `/staff/login`) — **PASS** (zero overflow, EN & KM bottom nav clean, balanced filter grid, `4 Teachers`, `42.4px` pagination buttons). Note: "Latest uploads" route is `/uploads` (not `/latest`).
  - Teacher pages (`/staff/materials`, Upload modal, `/staff/permissions`) — **PASS** (zero overflow, visible `44×44px` Sign out icon, clean Upload modal above bottom nav).
  - **Admin mobile pages not yet visually QA'd in browser** (the active browser session was a Teacher; sign in as Admin on `http://localhost:8002/staff/login` to visually verify `/staff`, `/admin/catalog/subjects`, `/admin/assignments`, `/admin/users`, and `/admin/activity` mobile cards).

---

## 6. Known Gotchas & Optional P2 Backlog

### Gotchas
- `minio/minio` and `minio/mc` images were unavailable on Docker Hub; `compose.yaml` uses drop-in `pgsty/minio:latest` and `pgsty/mc:latest`.
- Chrome DevTools MCP requires enabling **Allow remote debugging for this browser instance** in the default Chrome profile at `chrome://inspect/#remote-debugging` (`DevToolsActivePort`).
- `http://127.0.0.1:8002` and `http://localhost:8002` use separate session cookies.

### Optional P2 Polish (Not Yet Requested)
- Admin-session visual QA pass on mobile card layouts across all `/admin/*` pages
- Collapsible mobile `Filters (N)` toggle for pages with 4+ filters (e.g., `/admin/catalog/subjects`)
- Bump minor touch targets to `44px` (header brand link `40px`, filter/assignment chips `30–32px`, login back link `36px`)
- Default theme via `prefers-color-scheme` in `salashare.blade.php`
- Deduplicate `<x-form-errors />` on `assignments`, `catalog`, `placements`, and `telegram` modals
- Resolve numeric IDs to friendly labels on DataTable active filter chips
- Localize remaining hardcoded English `aria-label` strings in `salashare.blade.php` and `pagination.blade.php`
- Add modal focus trap/restore and arrow-key navigation on teacher picker & row-actions
- Use `Cache::many()` on `admin/telegram.blade.php`
- Add `opcache` & `--no-dev` in production `Dockerfile` stage, separate fast queue for Telegram alerts, and composite index `materials(uploaded_by, created_at)`
