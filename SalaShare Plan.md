# SalaShare: Project Plan

## 1. Goal

A study portal where teachers upload files and videos, and students find, view and download them.

**Structure:** Faculty > Major > Year > Semester > Subject

**Assumption:** one university. For many schools, add a `schools` level above Faculty before building.

## 2. Roles and permissions

| Action | Admin | Teacher | Student |
|---|:---:|:---:|:---:|
| Manage users | Yes | No | No |
| Manage faculties, majors, subjects | Yes | No | No |
| Upload materials | Yes | Only inside assigned scope | No |
| Edit or delete materials | All | Own only | No |
| Search, view, download | Yes | Yes | Yes, no login, no limit |

**Only staff sign in.** Students open the site and use it with no account. Anyone on the same network can view and download.

### Faculty delegation

| Role | Who they manage | Teaching assignments |
|---|---|---|
| University Admin | All staff, including Faculty Admins | University-wide |
| Faculty Admin (incl. Vice Dean, multi-faculty) | Faculty Staff and teachers across all assigned faculties (`faculty_user` pivot) | Any active teacher within their assigned faculties |
| Faculty Staff | Teachers in their assigned faculty | Any active teacher within their assigned faculty |

A faculty manager cannot transfer accounts to another faculty, grant a higher-level role, or assign teachers to scopes outside their assigned faculties. Direct assignments to subjects shared across faculties remain behind the university admin gate.

### Teacher scope (set by admin)

| Scope | Teacher can upload to | Example |
|---|---|---|
| Faculty | Every subject in that faculty | Head teacher of IT faculty |
| Major | Every subject in that major | Coordinator of Computer Science |
| Subject | One subject | C++ teacher |

A teacher can have several assignments. Every teacher can still view everything.

### Several teachers for one subject

There are **no classes**. The subject page lists its teachers, and students choose whose files to see.

```text
C++
 [All]  [Teacher Dara]  [Teacher Sokha]  [Teacher Vanna]
```

(Names are examples.) Selecting a teacher shows only that teacher's files and videos, grouped by week. Teachers edit or delete only their own files.

### New academic year: no re-upload

Files stay with the subject and the teacher, not with a group of students.

1. Admin clicks **Start new academic year**
2. Teacher assignments are copied, and the admin changes only what is different
3. Students see the existing files and videos automatically

The teacher does nothing unless they want to add or update a file. They can **hide** outdated files without deleting them. A file marked **this year only** (for example, an exam schedule) is hidden automatically at the next rollover.

## 3. Tech stack

- **Backend:** Laravel, MySQL
- **Frontend:** Blade, Alpine.js, Tailwind CSS
- **Files:** private Laravel disk on a Docker volume on the local server
- **Background jobs:** Laravel queue with Redis (video processing, Telegram alerts)
- **Run:** Docker Compose

## 4. Database

| Table | Main columns |
|---|---|
| `users` | name, email, password, role (admin or teacher), is_active |
| `faculties` | name_km, name_en |
| `majors` | faculty_id, name_km, name_en |
| `subjects` | code, name_km, name_en |
| `major_subject` | major_id, subject_id, year, semester |
| `teacher_assignments` | user_id, scope_type (faculty, major, subject), scope_id, academic_year_id |
| `academic_years` | name, is_current |
| `settings` | key, value (sensitive values encrypted) |
| `materials` | subject_id, uploaded_by, title, type, week, path, external_url, size, status, only_academic_year_id (optional) |
| `download_logs` | material_id, created_at |

`major_subject` lets several majors share one subject without duplicate files.

## 5. Pages

**Student (public):** home (choose faculty, major, year and semester, plus latest uploads), subject page with teacher selector and weeks, search, video player and PDF preview

**Teacher:** my uploads, upload form, edit material

**Admin:** dashboard, users, faculties, majors, subjects, teacher assignments, all materials, storage usage, settings

### Telegram settings (optional)

- On/off switch, **off by default**. The app works fully without Telegram
- Bot token, saved encrypted and hidden after saving
- Chat ID for each major or subject
- "Send test message" button
- Alerts go through the queue, so a Telegram error never blocks an upload

## 6. Design

- **Style:** liquid glass (translucent panels, soft blur, rounded corners, gentle light on edges)
- Use glass for the top bar, menus and cards. Keep a more solid background behind long text
- Provide a solid fallback for browsers without `backdrop-filter` and for reduced transparency, and limit blur so cheap phones stay smooth
- **Themes:** light and dark, following the device by default, with a switch that is remembered
- **Languages:** Khmer and English, using Laravel language files from the first page
- **Fonts:** Kantumruy Pro for Khmer, Roboto for English. Store both on the server, so they load without internet
- Give Khmer text extra line height, so subscripts are not cut off

```css
font-family: 'Roboto', 'Kantumruy Pro', sans-serif;
```

## 7. Upload rules

- Allowed: PDF, DOCX, PPTX, XLSX, ZIP, JPG, PNG, MP4
- Suggested limits: 50 MB for documents, 500 MB for videos (adjust to the server disk space)
- Large videos upload in chunks, so a weak connection does not restart from zero
- Keep the original file name, including Khmer, but store it under a random name

## 8. Security

- Check permission on the server for every upload, edit and delete (Laravel Policies)
- Public visitors can only read, and cannot download hidden files
- Check the real file type, not only the extension
- Never store uploads in a public folder that can run code
- Rate limit the admin and teacher login
- Back up the database and files, and test restoring them

## 9. Docker

| Service | Job |
|---|---|
| `nginx` | Web server, sends files and videos |
| `app` | Laravel (PHP-FPM) |
| `queue` | Same image as `app`, runs `php artisan queue:work` |
| `scheduler` | Same image as `app`, runs `php artisan schedule:work` |
| `mysql` | Database |
| `redis` | Queue and cache |

- Keep volumes for the database and uploaded files, or data is lost when containers are recreated
- Raise upload limits in both Nginx (`client_max_body_size`) and PHP (`upload_max_filesize`, `post_max_size`)
- For downloads, Laravel checks the file is not hidden, then Nginx sends the file (`X-Accel-Redirect`, `internal` location). Mount the uploads volume in both `nginx` and `app`
- Keep passwords in `.env`, never in the image or Git
- Run `composer` and `artisan` commands inside the `app` container

### Local network hosting

- The app is used only on the same network: `http://SERVER-IP:8000`
- Map port `8000:80` on the `nginx` service
- Give the server a fixed IP, and allow port 8000 in its firewall
- Do not forward the port on the router
- Plain HTTP means others on the network could capture passwords, so keep the Wi-Fi protected
- Telegram alerts need the server to have internet access

## 10. Build phases

### Phase 1: Core
- [x] Docker Compose setup (MySQL, Redis, MinIO/S3, Nginx, queue, scheduler, `compose.dev.yaml` live edit)
- [x] Base layout: liquid glass, dark/light themes, Khmer and English switch, local Roboto & Kantumruy Pro fonts
- [x] Laravel setup, staff login (hidden from public sidebar), admin dashboard at `/staff`, public student pages
- [x] Admin: faculties, majors, subjects (auto `SUB-NNN` code + multi-placement builder), staff accounts (password generator/copy + multi-faculty `faculty_admin`)
- [x] Teacher assignments (grouped 1 row/teacher, searchable teacher picker, multi-scope batch assign, duplicate lock, Faculty/Major filters) and permission guide (`/staff/permissions`)
- [x] Teacher: overview stats, assigned subjects panel, upload documents/text-only posts/chunked MP4 (with optional description & optional week), quick hide/publish toggle, edit, delete
- [x] Admin: academic year rollover (automatic default current year when assigning teachers)
- [x] Student: browse, teacher-first selector pills & dropdown, search, type filter (`TEXT`, `PDF`, `MP4`, `PNG`, `JPG`, `ZIP`, etc.), preview & download

**Done when:** a teacher uploads a PDF and a student downloads it on a phone, a second teacher cannot delete it, and after a new academic year starts, new students see the file without a re-upload.

### Phase 2: Comfort
- [x] Search and auto-applied filters with removable `×` active filter chips (no manual Apply button)
- [x] Compact video player (HTTP Range `206` support on both local and S3/MinIO) and PDF/image preview with origin-safe Back navigation
- [x] Remember the student's major and year in the browser
- [x] Shared `<x-data-table>`, `<x-sort-th>`, `<x-modal>`, `<x-row-actions>` (`...` menu), `<x-select-dropdown>`, custom pagination, and global confirmation modal across all admin/staff screens

### Phase 3: Extra
- [x] Optional Telegram alerts, configured by admin (encrypted token, queued alerts)
- [x] Download statistics & storage usage dashboard
- [x] Full-system append-only Activity Log (`/admin/activity`, secret-redacting, read-only for University Admins)
- [x] Installable mobile web app (PWA), which needs HTTPS first

## 11. AI agent skills (for Claude Code)

Install only what you need. Read a third-party skill before installing it, because it can tell your agent to run commands.

### UI UX Pro Max (design system and UI, supports Laravel)
Needs Python 3. Run inside Claude Code:

```text
/plugin marketplace add nextlevelbuilder/ui-ux-pro-max-skill
/plugin install ui-ux-pro-max@ui-ux-pro-max-skill
```

Repo: https://github.com/nextlevelbuilder/ui-ux-pro-max-skill

### Laravel Boost (official Laravel guidelines and skills)

```bash
composer require laravel/boost --dev
php artisan boost:install
```

Docs: https://laravel.com/docs/boost

### Superpowers (plan first, debugging, testing)

```text
/plugin marketplace add obra/superpowers-marketplace
/plugin install superpowers@superpowers-marketplace
```

Repo: https://github.com/obra/superpowers

### Web design guidelines (optional UI review)

```bash
npx skills add vercel-labs/agent-skills --skill web-design-guidelines
```

### First prompt to try

```text
/ui-ux-pro-max Design SalaShare, a mobile-first study portal for university students and teachers.
Stack: Laravel Blade, Alpine.js, Tailwind. Liquid glass style, light and dark mode.
Khmer (Kantumruy Pro) and English (Roboto), fonts stored locally.
Students do not log in.
Pages: staff login, public student home, subject page, upload form, admin dashboard.
```

## 12. Questions to decide

1. One university or many?
2. How much disk space does the server have, and where do backups go?
3. Should videos be downloadable, or is viewing enough for some?
4. Do students see all faculties, or their own major first?
5. Does an admin need to approve uploads before students see them?
