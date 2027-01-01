# Verdant Farm OS

A production-grade, server-rendered **Farm Management System** built with plain **PHP 8.2+**, **MySQL 8+** (PDO prepared statements only) and **vanilla HTML5 / CSS3 / JavaScript** — no React, Vue, Laravel, Symfony or Tailwind. The interface uses a modern agri-tech visual identity: a full-screen farm **background video**, cinematic overlays, glass-morphism cards, a premium data dashboard and dark mode.

> Demo data uses the anchor date **30 December 2026** (`Africa/Nairobi`).
> Take a look. The site is already hosted in the cloud and available for demonstration: https://verdant-farm-os.20.164.206.42.nip.io/
> 

https://github.com/user-attachments/assets/3fd1f106-77a8-4056-ac7e-fcddd538a9b6



---

## Table of contents

1. [Feature highlights](#feature-highlights)
2. [Requirements](#requirements)
3. [Installation](#installation)
4. [Demo credentials](#demo-credentials)
5. [Permission matrix](#permission-matrix)
6. [Editing the frontend (Site content & branding)](#editing-the-frontend-site-content--branding)
7. [Community chat, bulk SMS, produce tracker & task tracking](#community-chat-bulk-sms-produce-tracker--task-tracking)
8. [Background Video](#background-video)
9. [Project structure](#project-structure)
10. [JSON API (`/api/v1`)](#json-api-apiv1)
11. [Security model](#security-model)
12. [Automated tests](#automated-tests)
13. [Acceptance walkthrough](#acceptance-walkthrough)

---

## Feature highlights

- **Landing, auth and dashboard with background video** — MP4 (H.264) + WebM (VP9) clips at ~1080p with JPEG posters, cinematic overlays, glass cards, poster-first fallback, reduced-motion / data-saver handling, pause when hidden, Ken Burns + canvas dust particles (≤ 60), and per-user display preferences.
- **Dashboard** — 10 KPI cards and 7 Chart.js charts (Chart.js vendored locally, no CDN), all computed from real SQL via `CalculationService` (yield per hectare, cost per kg, gross margin, break-even yield, FCR, mortality rate, inventory turnover, ROI, labour cost per task).
- **Metadata-driven Ops engine** (`config/ops.php`) — one generic engine drives list / create / edit / inline AJAX edit / bulk actions / CSV export / pagination / sorting / search for **36 tables** grouped into Administration, Crops, Livestock, Finance, Inventory and HR & Tasks. The same metadata powers validation, FK dropdowns and the JSON API.
- **Admin console** — users (with per-user permission overrides and impersonation), roles & permission matrix, farms, settings (editable from the front end), **Site content & branding editor** (every word of the public frontend, logo, feature cards, footer, contact details), search, audit log, database backup and a media library with provenance, preview, upload replacement and slot swapping.
- **Crops & Plantings lifecycle** — create a planting from a crop/protocol, auto-generate field activities from the protocol, complete activities, record harvests that automatically create a traceable stock lot (`LOT-YYYYMMDD-XXXX`), an inventory item and a stock movement.
- **Livestock, Inventory, Equipment, Finance, HR & Tasks** — animals, health, breeding, production, feed types & allocations; stock levels with transactional movements and insufficient-stock rollback; equipment and logs; accounts, transactions, budgets, purchase/sales orders, suppliers, customers; employees, crews, SOP documents, time logs and assigned-scope-aware tasks.
- **Tasks with real assignment & status tracking** — assign several people and/or crews when creating a task, add or remove assignees on the task page (new assignees are notified), and move tasks through the full lifecycle **Pending → In progress → Completed / Cancelled** with a *Start* action, *Reopen* by switching the status back, automatic `completed_at` timestamps, overdue flags, and live status counters (All / Pending / In progress / Overdue / Completed / Cancelled) on the Tasks page. The list keeps the Task · Farm · Assignees · Due · Priority · Status · Actions columns, with Unassigned rows called out.
- **Community group chat** (`/community`) — channel-based group chat for every signed-in team member with a polling feed (5 s, pauses when the tab is hidden), Enter-to-send composer, auto-scroll and toast errors. Administrators with `community.manage` get a **Community moderation** console (`/community/manage`) where they can hide (restorable), restore or permanently delete messages, create / rename / reorder / delete channels, and mute or unmute members (permanent or 1 / 7 / 30 days). Muted members can read but not post; super admins cannot be muted. Every moderation action is audited.
- **Bulk SMS** (`/admin/sms`) — compose one text message and send it to all active members, a role, a farm team or hand-picked people. Preview recipients (with phone validation and normalisation to international format) before sending; every send creates a campaign with per-recipient delivery rows (sent / failed + gateway id or error) and a campaign detail page. Ships with a **Log driver** (records to `storage/logs/sms.log`, no real texts) and a generic **HTTP gateway driver** (JSON POST with Bearer key), configurable from the Bulk SMS page.
- **Produce tracker** (`/produce`) — follow every ongoing planting from planting date to harvest window: stage, expected harvest date, days remaining, % of growing period elapsed, expected yield and a readiness badge (**Planned**, **Growing**, **Ready soon** ≤ 14 days, **Ready now** ≤ 3 days, **Harvest window passed**, **Harvested**, **Failed**), filterable by readiness scope and farm.
- **Communication** — announcements (draft / schedule / publish / pin, audiences by role / farm / user, read receipts, unread badge, urgent toast + notification), direct and group messages, notification centre with per-category preferences.
- **Reports** — six reports (Harvest summary, Financial P&L, Cost-per-crop analysis, Inventory movement, Task completion, Livestock production) with filters, summary cards, a chart, a data table and CSV + PDF (dompdf) export.
- **JSON API** — `/api/v1/*` session-authenticated endpoints returning `{success, data, message, errors}` with consistent HTTP status codes and rate limiting.
- **Security** — PDO prepared statements everywhere, bcrypt passwords, CSRF on every state-changing request, login throttling (5 failures → 60 s lockout per IP + email), session regeneration, secure cookie flags, upload whitelist (jpg / png / pdf / mp4 / webm; 10 MB video cap), `e()` output escaping, append-only `activity_log`, friendly error pages, API rate limiting.

---

## Requirements

| Component | Version | Notes |
|---|---|---|
| PHP | 8.2+ (tested on 8.4.29) | Extensions: `pdo_mysql`, `mbstring`, `json`, `gd`, `dom`, `libxml`, `zip` (PDF export via dompdf) |
| MySQL | 8.0+ (tested on 8.4.5) | `utf8mb4` database |
| Composer | 2.x | Installs `dompdf/dompdf` (only dependency) |
| Web server | Apache 2.4 with `mod_rewrite` (or Nginx) | Document root must point at `public/`. PHP's built-in server also works for local use. |

No Node.js, no build step, no CDN — Chart.js is vendored at `public/assets/js/vendor/chart.umd.min.js`.

---

## Installation

1. **Get the code**

   ```bash
   git clone https://github.com/samsonmusyoka/verdant-farm-os.git
   cd verdant-farm-os
   ```

2. **Install PHP dependencies**

   ```bash
   composer install
   ```

3. **Create the database and load schema + seed**

   ```bash
   mysql -u root -p -e "CREATE DATABASE farm_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p farm_system < database/schema.sql
   mysql -u root -p farm_system < database/seed.sql
   ```

   `database/seed.sql` loads roles, the full permission catalogue, role grants, five demo users, two demo farms, plots, crops, plantings, field activities, harvests, livestock, inventory, equipment, finance, HR, tasks, announcements, messages and the `media_assets` provenance rows.

   **Upgrading an existing install** created before the community chat, bulk SMS, produce tracker and task upgrades: apply the incremental migration once — it only adds tables, permissions 64–67, role grants and two default chat channels, and leaves existing rows untouched:

   ```bash
   mysql -u root -p farm_system < database/migrations/2026_12_30_community_and_sms.sql
   ```

4. **Configure the environment**

   ```bash
   cp .env.example .env
   ```

   Edit `.env`: set `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` (long random string) and the `DB_*` credentials. `APP_TIMEZONE` defaults to `Africa/Nairobi`. Optionally set `MYSQLDUMP_BIN` if `mysqldump` is not on `PATH` (used by Admin → Backups).

5. **Point the web server at `public/`**

   - Apache: set `DocumentRoot .../public`; the bundled `public/.htaccess` rewrites everything to `public/index.php`.
   - Local development without Apache:

     ```bash
     php -S 127.0.0.1:8000 -t public public/index.php
     ```

6. **Permissions** — the web server user needs write access to `storage/logs`, `storage/backups`, `storage/exports` and `public/assets/uploads` (all content is git-ignored and kept with `.gitkeep` placeholders).

7. **Open** `http://127.0.0.1:8000` and sign in with a demo account below.

---

## Demo credentials

All seeded accounts use the password **`Admin@123`** (change it immediately in any real deployment). The login page itself is clean and does **not** list these credentials — they are documented here for testers.

| Name | Email | Role | Role ID |
|---|---|---|---|
| System Administrator | `admin@verdant.test` | Admin (super admin) | 1 |
| Grace Wanjiku | `manager@verdant.test` | Manager | 2 |
| Daniel Kimani | `manager2@verdant.test` | Manager | 2 |
| Peter Otieno | `worker@verdant.test` | Field Worker | 3 |
| Amina Hassan | `accountant@verdant.test` | Accountant | 4 |

---

## Permission matrix

Permissions are stored in the `permissions` table, granted to roles via `role_permissions` and optionally allowed/denied per user via `user_permissions` (a user override always wins over the role grant). The matrix is editable at **Admin → Roles → Permissions** (`/admin/roles/{id}/permissions`) and takes effect on the very next request — no re-login required. User overrides are managed at `/admin/users/{id}/permissions`.

Seeded totals: **Admin 67**, **Manager 53**, **Field Worker 14**, **Accountant 25** permissions.

| Module | Admin | Manager | Field Worker | Accountant |
|---|---|---|---|---|
| Dashboard | view | view | view | view |
| Announcements | view, create, publish, delete | view, create, publish, delete | view | view |
| Community | view, manage | view | view | view |
| Bulk SMS | view, send | view, send | — | — |
| Crops | view, create, update, delete | view, create, update, delete | view | view |
| Plantings | view, create, update, delete, approve | view, create, update, approve | view | view |
| Harvests | view, create, update, delete | view, create, update, delete | view, create | view |
| Plots | view, create, update, delete | view, create, update, delete | view | view |
| Livestock | view, create, update, delete | view, create, update, delete | view | view |
| Inventory | view, create, update, delete | view, create, update, delete | view | view |
| Equipment | view, manage | view, manage | view | view |
| Finance | view, create, update, delete, approve | view, create, update, approve | — | view, create, update, approve |
| Employees | view, manage | view, manage | — | view |
| Payroll | view, process | view | — | view, process |
| Tasks | view, create, assign, complete | view, create, assign, complete | view, complete | view |
| Reports | view, export | view, export | — | view, export |
| Media Library | view, manage | view, manage | view | view |
| Audit Log | view | view | — | view |
| Users | view, create, update, delete, assign_role, assign_permissions | view | — | view |
| Roles | view, manage | view | — | view |
| Farms | view, manage | view | view | view |
| Settings | view, update | view | — | view |
| Backups | manage | — | — | — |
| Impersonate user | impersonate | — | — | — |

Field-level notes:

- The **Ops engine** maps each of the 36 tables to its module permission via `config/ops.php` (`plots.*`, `finance.*`, `inventory.*`, `employees.*`, `tasks.*`, `farms.*`, `crops.*`, `harvests.*`, `plantings.*` for seasons, `livestock.*`, `equipment.*`), so the matrix above governs every generic CRUD screen and its `/api/v1/ops/{table}` endpoints.
- **Field Workers** only see tasks assigned to them (list, detail and completion), and receive `403` on finance, users, roles, settings, backups and reports.
- **Community**: every role can read and post in the group chat (`community.view`); moderating messages, channels and mutes requires `community.manage` (Admin by default, and Super Admin always).
- **Bulk SMS**: `sms.view` shows campaign history; `sms.send` is required to compose/send and to change gateway settings.
- **Dashboard**: every authenticated user may open `/dashboard`; the data is scoped to the user's farms. There is no separate `dashboard.*` permission.
- **Super Admin**: `Admin` role users flagged as Super Admin (users table `is_super_admin = 1`) bypass farm scoping and are the only ones who can assign the `Admin` role or grant/revoke Super Admin status (Admin → Users → New user / Edit user → "Super Admin" checkbox). A plain Admin can still create users with every other role.
- Quick check: sign in as `worker@verdant.test` → `/finance` returns **403**; after granting `finance.view` to the Field Worker role (or as a user override) the same user gets **200** on the next request.

---

## Editing the frontend (Site content & branding)

Sign in as Admin (or Super Admin) → **Administration → Site content** (`/admin/content`). Everything visitors see is editable from the browser, stored in the `settings` table (`content_*` rows for farm 1) and rendered on the next page load. A fresh install falls back to the built-in defaults in `app/services/ContentService.php`, so the site always renders even before anything is saved.

| Section | Editable fields |
|---|---|
| Brand & contact | Brand name (used in page titles, nav, sidebar, footer), tagline, contact email / phone / address (shown in the landing footer), **logo upload** (JPG/PNG/WebP ≤ 3 MB) with a one-click *Remove custom logo* that restores the default leaf mark |
| Landing hero | Eyebrow text, headline (first + highlighted part), hero paragraph, primary/secondary button labels, three trust badges |
| Live snapshot card | Card title and up to 8 bullet points — add or remove rows with the *Add bullet* / trash buttons |
| Feature cards | Fully dynamic list (up to 12): icon picker, title, description — **add or remove cards** freely; removing all hides the grid |
| Login screen & footers | Login heading and paragraph; login/register footer note (default "Secure session · CSRF protected · Role-based access."); landing footer line (blank = automatic copyright line); **background-footage credit line** (blank = automatic "Background footage: *title* by creator · license" from the active hero video's provenance, your own text to override it, or tick *Hide* to remove it); in-app footer note (blank = automatic "PHP *version* · MVC · PDO prepared statements") |

- Permissions: `settings.view` to open the page (Manager and Accountant see it read-only), `settings.update` to save (Admin / Super Admin). Every save is recorded in the audit log.
- The logo is applied everywhere at once: landing nav, login/register/forgot screens and the app sidebar. It is the same `logo_path` setting used by **Admin → Settings → Farm logo**.
- **Farm switcher**: the top-bar farm dropdown lists every farm you can access and — for users with `farms.manage` (Admin / Super Admin) — ends with **“+ Add farm…”**, which opens the new-farm form (`/admin/ops/farms/create`). The user menu in the top bar also links to **Farms**, **Site content**, **Farm settings**, **Media library** and notification preferences.
- Everything else on the site — farms, plots, crops, plantings, harvests, livestock, inventory, equipment, finance, employees, crews, tasks, farms, accounts, suppliers, customers, users, roles, announcements, media — is edited with full create / edit / delete from the sidebar modules, Admin → Users / Roles, Media Library, or **Data manager** (`/admin/data`), which lists all 36 Ops tables.

---

## Community chat, bulk SMS, produce tracker & task tracking

### Community group chat (`/community`)

- **Everyone chats, admins moderate.** Sidebar → **Community** (permission `community.view`, granted to all four roles) opens the channel list, a live message feed and the composer. Messages are stored in `community_messages` (linked to `community_channels`), author names/roles are joined at read time and all output is escaped with `e()`.
- **Live feed without a framework.** The chat view renders the latest 60 messages server-side; `public/assets/js/app.js → initCommunityChat` then polls `GET /api/v1/community/messages?channel={id}&after_id={lastId}` every 5 seconds (paused while the tab is hidden, backs off after 3 failures) and appends only new messages. Sending posts JSON to `POST /community/messages` with the `X-CSRF-Token` header (rate-limited 60 posts / minute); the form also works without JavaScript. Enter sends, Shift+Enter adds a new line, and a live character counter caps messages at 1 000 characters.
- **Moderation console** — Sidebar → Administration → **Community moderation** (`/community/manage`, permission `community.manage`). Super Admins always have access; the Admin role has it by default.
  - **Messages**: filter by channel and by All / Visible / Hidden. *Hide* keeps the row with an optional reason (restorable), *Restore* makes it visible again, *Delete* removes it permanently. Hidden messages disappear from the chat feed and the API for everyone.
  - **Channels**: create, rename, re-describe, reorder and delete channels (deleting a channel also removes its messages; the last remaining channel cannot be deleted).
  - **Members & mutes**: mute a member permanently or for 1 / 7 / 30 days with a reason, change the mute, or unmute. Muted members still read the chat but the composer is replaced by a notice and `POST /community/messages` returns a `422` error. Super Admins and yourself cannot be muted.
  - Every hide / restore / delete / channel / mute action is written to `activity_log`.
- **Default data**: two channels (`General`, `Market & produce`) and a welcome message are seeded.

### Bulk SMS (`/admin/sms`)

- **Audiences**: All active members, members with a given role, members with access to a farm, or hand-picked members. Step 1 is a preview form (`GET /admin/sms?preview=1&…`) that lists every resolved recipient, shows the normalised phone number and flags missing/invalid numbers — nothing is sent until you confirm.
- **Sending**: Step 2 validates the title (≤ 160 chars) and message (≤ 480 chars, with a live 160-character segment counter), recomputes the audience on the server (never trusts hidden fields) and creates an `sms_campaigns` row plus one `sms_messages` row per recipient. Each recipient is marked `sent` (with a gateway message id) or `failed` (with the reason, e.g. *Missing or invalid phone number in member profile*). Campaign status is `sent`, `partial` or `failed`.
- **Campaign history & detail**: `/admin/sms` lists the latest 25 campaigns; `/admin/sms/{id}` shows the message, audience, driver, totals and the per-recipient delivery table. Permissions: `sms.view` (Admin, Manager) and `sms.send` (Admin, Manager).
- **Drivers** (configured under **SMS gateway settings** on the Bulk SMS page):
  - `log` (default) — nothing leaves the server. Each message is recorded as `sent` with a `log-YYYYmmddHHMMSS-…` id and appended to `storage/logs/sms.log` (git-ignored). Use this to test campaigns safely.
  - `http` — `POST`s JSON `{"to":"+2547…","message":"…","sender_id":"…"}` to the configured gateway URL with `Content-Type: application/json` and, when an API key is saved, `Authorization: Bearer <key>`. A `2xx` response (and not `"success": false`) marks the row `sent`; anything else stores the HTTP status or gateway error message on the row. The API key is write-only in the UI (never rendered back; leave blank to keep, tick *Remove* to clear) and is never written to the audit log.
- **Phone numbers**: normalised to `+digits` (E.164-style). Numbers starting with `0` use the default country code (default `+254`, editable), `00…` becomes `+…`, and anything outside 8–15 digits is treated as invalid. Members without a phone are skipped with a `failed` row so the report stays accurate.

### Produce tracker (`/produce`)

- Sidebar → Overview → **Produce tracker** (permission `plantings.view`, available to every role, scoped to the user's farms). It shows ongoing plantings (`planned` / `growing`) by default with a readiness chip row: **Ongoing**, **Ready soon / now**, **Still growing**, **Harvested**, **All plantings** (plus a *Window passed* badge when relevant) and a farm filter.
- Each row shows crop (+ variety), planting code, plot, farm, season, planted date, area, plant count, expected harvest date, days to go (or days overdue), a progress bar for the % of the growing period elapsed, expected yield, quantity harvested so far and a link to the planting.
- **Readiness rules** (evaluated against today's date in the app timezone): `planned` → **Planned**; `growing` with expected date within 3 days (or today) → **Ready now**; within 14 days → **Ready soon**; expected date in the past and not yet harvested → **Harvest window passed**; further out → **Growing**; `harvested` → **Harvested**; `failed` → **Failed**.

### Tasks: assignment and status tracking (`/tasks`)

- **Create** with the multi-selects *Assign to people* and *Assign to crews* (or none). Every selected person — and every crew member linked to a user account — gets a `task_assigned` notification; the creator does not notify themselves.
- **Task detail** (`/tasks/{id}`) lists each assignment with a *Remove* button and a form to assign more people / crews to an existing task (blocked while completed or cancelled; reopen first). Changes are audited.
- **Lifecycle**: `pending` → **Start** (any user with `tasks.complete`, including Field Workers on their own tasks) → `in_progress` → **Mark complete** (`tasks.complete`) → `completed` with `completed_at`. Users with `tasks.assign` can switch any task between Pending / In progress / Completed / Cancelled; reopening a completed or cancelled task clears `completed_at` and notifies assignees when a task is cancelled or reopened. Completing can optionally log hours to `time_logs`; deleting a task that already has time logs is refused with a clear message.
- **Overdue** is computed as `status IN (pending, in_progress) AND due_date < today`, flagged in the list and detail, filterable with the *Overdue* chip, and surfaced as `overdue_task` notifications.

---

## Background Video

Every public-facing surface is backed by a real, free stock clip sourced from **Pexels** and re-encoded locally to MP4 (H.264) + WebM (VP9) at 1920×1080 with a matching JPEG poster. Templates never hard-code a URL: each page asks `MediaService::forSlot($slot)` for its media bundle, which resolves the slot's active asset from the `media_assets` table + `media_asset_slots` mapping, falling back to `config/media.php` defaults.

### Slots and files

| Slot | Used on | Video (MP4 / WebM) | Poster |
|---|---|---|---|
| `hero` | Landing page `/` | `public/assets/video/hero-tractor.mp4` · `.webm` | `public/assets/posters/hero-tractor.jpg` |
| `auth` | `/login`, `/register`, `/forgot-password` | `public/assets/video/auth-irrigation.mp4` · `.webm` | `public/assets/posters/auth-irrigation.jpg` |
| `dashboard` | App dashboard backdrop (dark emerald overlay) | `public/assets/video/dashboard-field.mp4` · `.webm` | `public/assets/posters/dashboard-field.jpg` |

Fallback poster if every file is missing: `public/assets/img/poster-fallback.svg` (bundled SVG, never a broken player).

### Provenance (free stock footage, Pexels License)

The same provenance is stored in the `media_assets` table (`database/seed.sql`) and in `config/media.php`, and can be edited in **Admin → Media Library**.

| Slot | Title | Creator | Source | License |
|---|---|---|---|---|
| `hero` | Aerial tractor spraying a green farm field | Jozef Papp | https://www.pexels.com/video/aerial-view-of-a-tractor-spraying-a-field-16648081/ | Pexels License — https://www.pexels.com/license/ |
| `auth` | Irrigation sprinkler watering a farm field | William Adams | https://www.pexels.com/video/an-irrigation-sprinkler-spraying-water-on-a-farm-field-13967547/ | Pexels License — https://www.pexels.com/license/ |
| `dashboard` | Cornfield under a golden-hour sky | Matthias Groeneveld | https://www.pexels.com/video/drone-footage-of-rural-field-13742207/ | Pexels License — https://www.pexels.com/license/ |

Pexels License summary: free for commercial and non-commercial use, no attribution required, no redistribution of unaltered clips as stock. Attribution is recorded here and in the database for good practice.

### Required markup, overlays and glass cards

Rendered by `app/views/partials/bg-video.php`:

```html
<div class="bg-stage bg-stage--hero" data-bg-video data-variant="hero">
    <img class="bg-poster" src="/assets/posters/hero-tractor.jpg" alt="" aria-hidden="true" decoding="async" fetchpriority="high">
    <video class="bg-video" autoplay muted loop playsinline preload="metadata" poster="/assets/posters/hero-tractor.jpg" width="1920" height="1080" aria-hidden="true" tabindex="-1">
        <source src="/assets/video/hero-tractor.webm" type="video/webm">
        <source src="/assets/video/hero-tractor.mp4" type="video/mp4">
    </video>
    <canvas class="bg-particles" data-bg-particles aria-hidden="true"></canvas>
    <div class="bg-overlay bg-overlay--hero"></div>
</div>
```

- Overlay (landing/auth): `linear-gradient(180deg, rgba(0,0,0,0.30), rgba(0,0,0,0.65))`; dashboard overlay: dark emerald `#022c22` at 70–85 % strength.
- Glass-morphism cards: `rgba(255,255,255,.08)` background, `backdrop-filter: blur(16px)`, `1px solid rgba(255,255,255,.15)` border.
- The poster `<img>` is always rendered first (poster-first), the `<video>` is only emitted when at least one encoded file actually exists on disk (`MediaService::decorate()` checks `file_exists`), and is layered above the poster.

### Runtime behaviour (`public/assets/js/app.js` → `initBackgrounds` / `initPrefs`)

| Condition | Result |
|---|---|
| Default desktop | Video plays muted, looped, inline when the stage is in view; poster hidden underneath; particles stop once video is playing. |
| `prefers-reduced-motion: reduce` | Poster only — video is not played, no Ken Burns, no canvas particles. Reacts live to the media-query changing. |
| `navigator.connection.saveData` or `effectiveType` of `slow-2g` / `2g` / `3g` | Poster only. |
| User preference "Low data mode" (localStorage `verdant:low-data` = `1`) | Poster only. |
| User preference "Animated background" off (localStorage `verdant:animated-bg` = `0`) | Poster only, no Ken Burns, no particles. |
| Tab hidden (`visibilitychange`) or stage scrolled out of view (`IntersectionObserver`, threshold 0.05) | Video paused, animation loop stops; resumes when visible again. |
| Video file missing or playback/`error`/`stalled` event | Falls back to poster + Ken Burns motion (if animation allowed) + canvas dust particles (hero 48, dashboard 28 — never more than 60), never a broken player. |
| No `<video>` element (all files missing) | Poster + overlay + particles render exactly as above. |

Display preferences are stored in `localStorage` and exposed in the top-bar display-preferences popover (`app/views/partials/display-prefs.php`) on the landing page, auth screens and app shell. Defaults come from **Admin → Settings** (`animated_background_default`, `low_data_mode_default`) and are injected into `window.APP.defaults`.

### Replacing or re-encoding a clip

**Option A — Media Library (no code changes).** Sign in as Admin → **Media Library** (`/admin/media`):

- *Replace file* on an asset: upload a new `.mp4` / `.webm` (video, ≤ 10 MB) or `.jpg` / `.jpeg` / `.png` / `.webp` (image, ≤ 3 MB). The whitelist also accepts `.pdf` documents (≤ 10 MB) elsewhere in the app; the stored file name is generated server-side and never trusted from the client.
- *Activate* an asset for a slot (hero / auth / dashboard) — the change is immediate for every page.
- *Edit provenance* (title, creator, source URL, license, license URL) — stored in `media_assets`.

**Option B — files + ffmpeg.** Overwrite the files in `public/assets/video/` and `public/assets/posters/` with the same names (or add a new asset row and activate it). Recommended encode settings:

```bash
# MP4 — H.264, yuv420p, fast-start, no audio, ~4–8 MB for 20–30 s at 1080p
ffmpeg -i source.mp4 -vf "scale=1920:-2:flags=lanczos,fps=24" -c:v libx264 -profile:v main -pix_fmt yuv420p \
       -crf 27 -preset slow -movflags +faststart -an public/assets/video/hero-tractor.mp4

# WebM — VP9, no audio
ffmpeg -i source.mp4 -vf "scale=1920:-2:flags=lanczos,fps=24" -c:v libvpx-vp9 -crf 36 -b:v 0 -row-mt 1 -an \
       public/assets/video/hero-tractor.webm

# Poster — 1920×1080 JPEG from ~2 s in
ffmpeg -ss 00:00:02 -i source.mp4 -frames:v 1 -q:v 3 \
       -vf "scale=1920:1080:force_original_aspect_ratio=increase,crop=1920:1080" public/assets/posters/hero-tractor.jpg
```

Design ceilings are documented in `config/media.php` (`design.max_video_bytes` 8 MB, `max_poster_bytes` 300 KB, 1920×1080). After swapping files, hard-refresh once so the browser picks up the new asset; the slot mapping itself needs no change.

---

## Project structure

```text
farm-system/
├── app/
│   ├── bootstrap.php              # Env, config, error handling, session, timezone
│   ├── core/                      # DB (PDO), Router, Request/Response, Auth, CSRF, Validator,
│   │                              # Logger, RateLimiter, View, helpers (e(), url(), icon(), fmt_*)
│   ├── middleware/                # AuthMiddleware (session + throttle), PermissionMiddleware (RBAC + farm scope)
│   ├── controllers/               # Landing, Dashboard, Ops, Planting, Task, Produce, Community, Sms, Report,
│   │                              # Announcement, Message, Notification, Media, Admin, Setting, Content, User, Role
│   │   └── Api/                   # ApiController + Auth / Dashboard / Ops / Notification / Announcement / Community / Media
│   ├── services/                  # OpsService, MediaService, PlantingService, InventoryService,
│   │                              # CalculationService, ReportService, AnnouncementService, CommunityService,
│   │                              # SmsService, ContentService, NotificationService, FeedService, BackupService, AuditService
│   ├── models/                    # Placeholder — data access lives in services (PDO prepared statements)
│   └── views/
│       ├── layouts/               # public.php, auth.php, app.php (dark mode, sidebar, topbar)
│       ├── partials/              # bg-video, display-prefs, sidebar, topbar, flash, pagination
│       ├── landing/, auth/, dashboard/, ops/, plantings/, tasks/, produce/, community/, reports/
│       ├── announcements/, messages/, notifications/, admin/ (incl. sms/), errors/
├── config/
│   ├── config.php                 # Reads .env → app, db, session, uploads, throttle, rate limits
│   ├── routes.php                 # Full route table (web + /api/v1)
│   ├── permissions.php            # UI metadata for the RBAC matrix
│   ├── ops.php                    # 36-table metadata registry for the Ops engine
│   └── media.php                  # Background-video slots, provenance defaults, design ceilings
├── database/
│   ├── schema.sql                 # All tables, FKs, indexes (utf8mb4 / InnoDB)
│   ├── seed.sql                   # Permissions, roles, users, demo data, media_assets
│   └── migrations/                # Incremental SQL migrations (2026_12_30_community_and_sms.sql)
├── public/
│   ├── index.php                  # Front controller
│   ├── .htaccess                  # Rewrite all requests → index.php
│   └── assets/
│       ├── css/app.css            # Design system: glass cards, overlays, dark mode, responsive
│       ├── js/app.js              # Background video controller, prefs, charts, AJAX forms, matrices
│       ├── js/vendor/chart.umd.min.js
│       ├── img/                   # logo-mark.svg, poster-fallback.svg
│       ├── video/                 # hero-tractor / auth-irrigation / dashboard-field .mp4 + .webm
│       ├── posters/               # Matching 1920×1080 JPEG posters
│       └── uploads/               # Runtime uploads (git-ignored)
├── storage/
│   ├── logs/                      # app-YYYY-MM-DD.log, php-error.log (git-ignored)
│   ├── backups/                   # SQL dumps from Admin → Backups (git-ignored)
│   └── exports/                   # Generated exports (git-ignored)
├── tests/                         # CLI test suites + runner (see below)
├── vendor/                        # Composer dependencies (dompdf) — git-ignored
├── .env.example                   # Environment template
├── .gitignore
├── composer.json / composer.lock
└── README.md
```

---

## JSON API (`/api/v1`)

All endpoints are session-authenticated (the same `verdant_session` cookie as the web UI — no tokens to manage), rate limited to **180 requests / 60 s** per session/IP (login: 20 / 60 s), and return a consistent envelope:

```json
{ "success": true,  "data": { }, "message": "OK",  "errors": null }
{ "success": false, "data": null, "message": "Validation failed", "errors": { "field": ["message"] } }
```

| Method | Endpoint | Purpose | Permission |
|---|---|---|---|
| POST | `/api/v1/auth/login` | Sign in (returns user + CSRF token) | public |
| POST | `/api/v1/auth/logout` | Sign out | auth |
| GET | `/api/v1/auth/me`, `/api/v1/me` | Current user, role, permissions, farms | auth |
| GET | `/api/v1/dashboard` | KPIs + charts + calculations in one call | auth |
| GET | `/api/v1/dashboard/kpis` | 10 KPI cards | auth |
| GET | `/api/v1/dashboard/charts` | 7 chart datasets | auth |
| GET | `/api/v1/dashboard/calculations` | Derived metrics (yield/ha, cost/kg, margin, break-even, FCR, mortality, turnover, ROI, labour/task) | auth |
| GET | `/api/v1/ops/{table}` | Paginated list (`page`, `per_page`, `sort`, `dir`, `q`, …filters) | `ops:table:view` |
| GET | `/api/v1/ops/{table}/{id}` | Single record | `ops:table:view` |
| POST | `/api/v1/ops/{table}` | Create (`201`) | `ops:table:create` |
| PUT / PATCH | `/api/v1/ops/{table}/{id}` | Update | `ops:table:update` |
| DELETE | `/api/v1/ops/{table}/{id}` | Delete | `ops:table:delete` |
| POST | `/api/v1/ops/{table}/{id}/inline` | Inline cell update | `ops:table:update` |
| POST | `/api/v1/ops/{table}/bulk` | Bulk action (`action`, `ids[]`) | `ops:table:update` |
| GET | `/api/v1/ops/{table}/options/{field}` | FK dropdown options | `ops:table:view` |
| GET | `/api/v1/notifications` | Notification feed + unread count | auth |
| POST | `/api/v1/notifications/{id}/read`, `/read-all` | Mark read | auth |
| GET | `/api/v1/announcements` | Active announcements for the user | `announcements.view` |
| POST | `/api/v1/announcements/{id}/read` | Record read receipt | `announcements.view` |
| GET | `/api/v1/community/messages` | Community chat feed for polling (`channel`, `after_id`, `limit`) | `community.view` |
| GET | `/api/v1/media` | Slots, resolved media and asset library | `media.view` |
| POST | `/api/v1/media/activate` | Swap the asset for a slot | `media.manage` |

Status codes: `200` OK, `201` Created, `204`/`200` on delete, `302` for web form posts, `401` unauthenticated, `403` permission denied, `404` unknown route/table/record, `419` CSRF token missing or invalid, `422` validation errors, `429` throttled (with `Retry-After`), `500` unexpected (logged, generic message).

Any non-GET request must include the CSRF token — either the `X-CSRF-Token` header or a `csrf_token` body field (JSON bodies are parsed natively by `Request`). JSON requests are detected via `Accept: application/json`, `Content-Type: application/json` or `X-Requested-With: XMLHttpRequest`.

---

## Security model

| Control | Implementation |
|---|---|
| SQL injection | Every query uses PDO prepared statements (`ATTR_EMULATE_PREPARES = false`); table/column identifiers come only from `config/ops.php` metadata with an allow-list check. |
| Passwords | `password_hash()` with bcrypt (`PASSWORD_DEFAULT`), verified with `password_verify()`; minimum 8 characters. |
| CSRF | Per-session token validated by `CSRF::validate()` on every state-changing request (web forms, `_method` spoofed PUT/DELETE, JSON API). Failure → `419` and an `activity_log` entry. Token rotates on login. |
| Login throttling | 5 failed attempts per **IP + email** within 60 s → 60 s lockout (`login_attempts` table). During lockout even the correct password is refused with `429` / retry-after. Every attempt is written to `sessions_log` (`login`, `login_failed`, `lockout`, `logout`). |
| Sessions | `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS (or `X-Forwarded-Proto: https`), session ID regenerated on login and privilege change, destroyed on logout. |
| Authorisation | Role permissions + per-user allow/deny overrides, enforced centrally by `PermissionMiddleware` for every route (web and API) and re-checked per operation in services. |
| Impersonation | Admin-only (`admin.impersonate`), recorded in `activity_log`, shows an "impersonation bar" with a stop button; permissions are those of the impersonated user, never the admin's. |
| File uploads | Extension + MIME + size whitelist (`mp4`, `webm` ≤ 10 MB; `jpg/jpeg/png/webp` ≤ 3 MB; `pdf` ≤ 10 MB), server-generated stored names, files written under `public/assets/uploads` or the media folders, never executed as PHP. |
| XSS | All output escaped through `e()` (`htmlspecialchars` with `ENT_QUOTES`); JSON responses use `json_encode` with safe flags. |
| Audit trail | `activity_log` is append-only (no update/delete paths in code); login/logout/lockout in `sessions_log`; record-level create/update/delete/bulk events logged with the acting user and IP. |
| Error handling | `ErrorRenderer` shows a friendly branded error page (`app/views/errors/error.php`) for 403/404/419/429/500; stack traces only in `storage/logs` when `APP_DEBUG=true`, never to the browser. |
| Secrets | Credentials live in `.env` (git-ignored); `.env.example` documents the variables. |
| SMS gateway key | The bulk-SMS API key is stored in `settings`, never rendered back into HTML (write-only form field with an explicit "remove key" checkbox), and never written to `activity_log` or the SMS log for the `log` driver. |
| API abuse | Per-route rate limiting via `RateLimiter` (DB-backed sliding window); API default 180 req / 60 s, login 20 / 60 s. |

---

## Automated tests

The suites run from the command line against the configured database (they create and clean up their own rows, leaving seed data untouched). From the project root:

```bash
php tests/run.php
```

Or run a single suite:

```bash
php tests/test_login_throttle.php
php tests/test_csrf_rejection.php
php tests/test_permission_denial.php
php tests/test_stock_rollback.php
php tests/test_missing_video_fallback.php
```

| Suite | What it proves |
|---|---|
| `test_login_throttle.php` | 5 wrong passwords for the same IP + email → 6th attempt is flagged locked with `retry_after > 0`; the correct password is refused during the lockout; `sessions_log` records `login_failed` and `lockout`. |
| `test_csrf_rejection.php` | Missing token → `419`; wrong token → `419`; body token passes; `X-CSRF-Token` header passes; `_method=PUT` without token → `419`; GET passes; a token from another session is rejected. |
| `test_permission_denial.php` | Field Worker can `tasks.view` / `tasks.complete` but lacks `finance.view`, `users.view`, `reports.export`; the middleware returns `403` on `/finance` and on `ops:table:view` for `transactions`, allows `/tasks`; impersonating the worker does not leak admin permissions; Admin is allowed; unknown Ops table → `404`. |
| `test_stock_rollback.php` | Over-issuing stock throws `Insufficient stock` and leaves quantity and movements unchanged; a nested transaction rollback restores stock + movement; a valid in/out pair adds and removes movements correctly (with cleanup). |
| `test_missing_video_fallback.php` | Missing files → `available=false`, null video URLs, local poster fallback; partial/missing media renders poster + overlay + particles with **no** `<video>`; SVG placeholder variant; healthy slot renders `<video class="bg-video" autoplay muted loop playsinline preload="metadata" poster="…">` with WebM + MP4 sources; auth/dashboard overlay classes; poster asset exists. |

A full smoke test of every page, the Ops engine, planting → activity → harvest → stock lot, reports CSV/PDF, announcements, messages, notifications, user overrides, role matrix, impersonation, backup, media swap, CSRF and throttling over HTTP was also run against the built-in PHP server; the database was returned to the seed state afterwards.

The same HTTP smoke pass covered the newer modules: creating a task with several assignees (one `task_assignments` row and one notification per person), start → complete → cancel → reopen → status changes, adding/removing an assignee, and deleting a task without time logs; posting/hiding/restoring/deleting community messages, live feed polling via `/api/v1/community/messages`, muting a member (their JSON post returns `422` with the ban reason and the page shows a muted banner) and unmuting; previewing an SMS audience, sending a campaign in `log` driver mode (valid phones sent, missing phone recorded as failed, campaign `partial`) and the worker getting `403` on `/admin/sms`; and the produce tracker scopes and readiness badges (`Ready now`, `Ready soon`, `Harvest window passed`) for admin and worker.

---

## Acceptance walkthrough

1. **Fresh install** — load `database/schema.sql` + `database/seed.sql`, copy `.env.example` → `.env`, `composer install`, open `/` → landing page plays the hero video with glass cards; `/login` plays the irrigation clip. Disable a video file → poster + overlay render, no broken player.
2. **Video fallback** — enable OS reduced motion (or DevTools → Rendering → `prefers-reduced-motion: reduce`) → poster only, no motion. Toggle **Low data mode** in the display-preferences popover → poster only. Switch tabs or scroll the stage out of view → video pauses.
3. **Sign in** as `admin@verdant.test` / `Admin@123` → dashboard shows 10 KPI cards and the 7 charts (yield, plantings, revenue, costs, livestock, budget, inventory) from real data.
4. **Roles & permissions** — Admin → Roles → Field Worker → Permissions: tick `finance.view`, save; sign in as `worker@verdant.test` → `/finance` now opens. Untick → `403` again on the next request. User-specific overrides work the same way from Admin → Users → Permissions.
5. **Ops engine** — open any alias (e.g. `/crops/plots`, `/finance/transactions`, `/inventory/items`) → sort, search, paginate, inline-edit a cell, bulk update, export CSV, create/edit/delete a record. All 36 tables are reachable from Admin → Data.
6. **Planting lifecycle** — as `manager@verdant.test`: Crops → Plantings → Create → at least 3 field activities are generated from the protocol → complete one → record a harvest → the planting becomes `harvested`, a lot `LOT-YYYYMMDD-XXXX` and inventory item + stock movement appear, and dashboard/report numbers update.
7. **Field Worker scope** — as `worker@verdant.test`, `/tasks` lists only tasks assigned to them; completing one works; `/finance`, `/admin/users`, `/reports` return the friendly `403` page.
8. **Announcements** — as manager: Announcements → Create → Publish (or schedule) with audience "All" → as worker the unread badge appears and a toast fires for urgent items; opening the announcement records a read receipt visible to the author.
9. **Low-stock / overdue notifications** — reorder-level items and overdue tasks generate notifications in the bell menu and on `/notifications`; per-category preferences live at `/settings/notifications`.
10. **Admin extras** — Settings: rename the farm, upload a logo, switch the hero media slot, change default display preferences → reflected on the front end. Media Library: edit provenance, upload a replacement, swap the hero asset. Backup: create a dump → file appears under `storage/backups`. Audit Log: every change above is listed with actor, IP and timestamp.
11. **Security audit** — submit a form without `csrf_token` → `419` page; fail login 5 times → `429` with lockout; call `/api/v1/ops/plots` as worker → `403` JSON envelope; call any `/api/v1/*` endpoint too rapidly → `429` JSON.
12. **Task assignment & status tracking** — `/tasks`: create a task and pick several people and/or crews in the assignee lists → one row per assignee appears under the task and each gets a notification; the status chips (All / Pending / In progress / Overdue / Completed / Cancelled) show live counts and filter the table; use Start, Mark complete (optional hours) and the Change status select to move a task through its lifecycle and back to Pending (reopen); add or remove assignees on the task page while it is still open. As `worker@verdant.test` only tasks assigned to them are listed.
13. **Community chat & moderation** — as any signed-in user open `/community`, pick a channel, send a message → it appears in the feed at once and other open tabs receive it by polling (`/api/v1/community/messages`). As a super admin/moderator open `/community/manage`: hide a message (it disappears from the chat and the feed), restore it, delete it, create/rename/delete a channel, and mute a member for N days with a reason → that member sees the muted banner and their posts are refused with the reason until unmuted.
14. **Bulk SMS** — `/admin/sms`: choose an audience (all, role, farm or individual members) → Preview recipients shows valid/invalid phone counts → write a message and send. Without an HTTP gateway configured, the `log` driver writes one entry per recipient to `storage/logs/sms.log` and the campaign detail page lists sent and failed rows (a member with a missing/invalid phone is failed with the reason). Set a gateway URL/API key under SMS gateway settings (key is write-only) to deliver over HTTP. Managers have `sms.view`/`sms.send`; the Field Worker gets `403`.
15. **Produce tracker** — `/produce` lists ongoing plantings with progress, expected yield and harvested-to-date; chips filter to Ongoing / Ready soon / Ready now / Still growing / Harvested / All and the farm select narrows to one farm. Readiness is computed from expected harvest date vs today: within 3 days → **Ready now**, within 14 days → **Ready soon**, past → **Harvest window passed**. "Open planting" goes to the planting detail.

---

## Credits

- Background footage: Pexels (free stock video, Pexels License) — Jozef Papp, William Adams, Matthias Groeneveld. See [Background Video](#background-video) for full provenance.
- Charts: Chart.js (MIT), vendored locally.
- PDF export: dompdf (LGPL-2.1).

