# QuestBoard

> **Live Interactive Preview (GitHub Pages):** https://asherdeguzman.github.io/QuestsBoard/  
> *(Client-side `localStorage` preview with tasks, Kanban board, XP ledger, quests, achievements, leaderboard, Pip companion, ERD, and screenshots. For full authentication, role-based access control, the `/admin` console, MySQL/MariaDB persistence, and automated tests, run the Laravel backend locally using the setup steps below.)*

A gamified productivity and task-management web application built with **Laravel 13**, **MySQL/MariaDB**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, and **Chart.js**.

QuestBoard pairs dependable task and project management with an audited, transaction-safe XP ledger, deterministic leveling, timezone-aware streaks, daily/weekly quests, achievements, leaderboards with privacy opt-out, and an administrator console with audit logging.

---

## Instructor & Evaluator Guide

### Demo & Admin Accounts

All accounts below are automatically created when running `php artisan migrate:fresh --seed`:

| Role | Display Name | Username | Email | Password | Access & Notes |
| --- | --- | --- | --- | --- | --- |
| **Administrator** | Elena Vance | `admin_elena` | `admin@questboard.test` | `AdminPass123!` | Full access to the Admin Console at `/admin` |
| **User (Primary Demo)** | Alex Rivera | `alex_rivera` | `alex@questboard.test` | `Password123!` | Pre-seeded with projects, active & completed tasks, 4-day streak, quests, and achievements |
| **User** | Maya Lin | `maya_lin` | `maya@questboard.test` | `Password123!` | Active on leaderboard (`America/New_York`) |
| **User** | Daniel Okafor | `dan_okafor` | `daniel@questboard.test` | `Password123!` | Active on leaderboard (`Europe/London`) |
| **User (Opted Out)** | Sofia Patel | `sofia_patel` | `sofia@questboard.test` | `Password123!` | Opted out of public leaderboards (privacy demonstration) |

> **Important Notes for Evaluation:**
> - **Admin Access & Security:** Public registration (`/register`) always assigns the standard `user` role (`role`, `is_active`, and `total_xp` are excluded from mass assignment). Sign in with **`admin@questboard.test` / `AdminPass123!`** to evaluate `/admin`, or promote another user from `/admin/users`. Visiting `/admin` as a standard user returns `403 Forbidden`.
> - **Password Reset Emails:** `.env.example` uses `MAIL_MAILER=log`, so password reset links requested at `/forgot-password` are written to `storage/logs/laravel.log` instead of requiring an external SMTP server.
> - **Avatar Uploads:** Run `php artisan storage:link` during setup so uploaded user avatars display properly.
> - **Automated Tests Without MySQL:** `php artisan test` runs immediately against an in-memory SQLite database (`phpunit.xml`), so tests can be verified even before configuring MySQL.
> - **Documentation & Visuals in Repository:** Includes the normalized ER diagram (`docs/erd.png`) and 10 application screenshots (`docs/screenshots/`).

### Suggested Walkthrough Checklist

1. **Admin Console (`/admin`)** — Sign in as `admin@questboard.test` (`AdminPass123!`):
   - **Dashboard (`/admin`)**: View platform analytics with 7/14/30-day switcher, Chart.js activity trends, and recent audit entries.
   - **Users (`/admin/users`)**: Search/inspect users, update roles, deactivate/reactivate accounts (deactivated accounts are immediately blocked from logging in or accessing routes), and apply manual XP adjustments (requires a mandatory reason and records a ledger entry + audit log).
   - **Global Categories (`/admin/categories`)**, **Quests (`/admin/quests`)** (Draft → Active → Expired/Archived), **Achievements (`/admin/achievements`)**, and **Platform Settings (`/admin/settings`)** (default priority XP: Low `10`, Medium `20`, High `35`, Urgent `50`, Max `200`).
   - **Audit Logs (`/admin/audit-logs`)**: Inspect the immutable record of administrative actions.
2. **Standard User Flow (`/dashboard`)** — Sign in as `alex@questboard.test` (`Password123!`):
   - **Tasks (`/tasks`)**: Toggle between List and Kanban Board views, filter/search tasks, create a task, and mark it complete to observe live XP, streak, quest progress, and achievement updates.
   - **Idempotent XP Verification**: Reopen a completed task and complete it again — the immutable XP ledger (`/profile`) guarantees no duplicate XP is awarded.
   - **Leaderboard Privacy (`/leaderboard`)**: Compare Weekly vs. All-Time rankings; confirm `Sofia Patel` is hidden due to privacy opt-out and no user emails are exposed.
   - **Profile & Notifications (`/profile`, `/notifications`)**: Review notifications, timezone settings, avatar upload, leaderboard opt-out toggle, and full XP transaction history.

---

## Key Features

### Core Productivity (P0)
- **Authentication & Role-Based Access**: Registration (always assigns standard `user` role), login with rate limiting, logout, password reset, account activation enforcement, and protected admin middleware.
- **Task Management**: Create, view, edit, start, complete, reopen, archive, and delete tasks with List & Kanban Board views, search, multi-filter bar (status, priority, category, project, due date), and server-calculated XP rewards.
- **Categories & Projects**: Personal & admin-managed global categories (safe predefined color/icon palettes) and projects with live completion percentage. Deleting a category or project preserves linked tasks (`NULL` foreign key).
- **Idempotent XP Ledger & Deterministic Levels**: Every XP change is recorded in an immutable `xp_transactions` ledger with unique `idempotency_key` enforcement. Reopening and re-completing a task never awards duplicate XP. Level formula: `XP(L) = 100 × (L − 1)²` (Level 1 = 0 XP, Level 2 = 100 XP, Level 3 = 400 XP, Level 4 = 900 XP).
- **User Dashboard**: Live level/XP progress bar, active & longest streak, focus tasks, quick-add task widget with live XP preview, 7-day XP velocity Chart.js bar chart, active quests, recent achievements, and recent XP ledger entries.

### Progression & Social (P1)
- **Timezone-Aware Streaks**: Tracks consecutive local calendar days per user timezone, prevents same-day double counting, resets active streak on a missed local day while retaining longest streak.
- **Daily & Weekly Quests**: Admin-authored challenges with draft/active/expired/archived lifecycle, timezone-normalized period boundaries, server-side progress calculation, and one-time reward payout per cycle.
- **Achievements**: Server-evaluated milestones (`tasks_completed`, `high_priority_completed`, `streak_days`, `projects_completed`, `quests_completed`, `total_xp`) with one-time unlocks and optional bonus XP.
- **Leaderboards**: Period-accurate Weekly XP and All-Time rankings with deterministic tie-breaking (XP descending, earliest qualifying award timestamp), pagination, opt-out privacy support, and zero private email exposure.
- **Database Notifications & Profile Settings**: Level-up, quest completion, and achievement unlock alerts; profile editing, timezone selection, avatar upload/removal, leaderboard opt-out, password update, and full XP ledger history.

### Administration
- **Admin Dashboard**: SQL aggregate metrics (7/14/30-day switcher), dual-series Chart.js activity trend, and recent audit trail.
- **Admin Management**: User search/inspection, role changes, account deactivation/reactivation, compensating manual XP adjustments (with mandatory audit reason), global category CRUD, quest CRUD & publish/expire lifecycle, achievement CRUD, configurable task priority XP rewards, and immutable security audit logs.

---

## Prerequisites

- **PHP** 8.3+ (verified on PHP 8.5.12) with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `bcmath`
- **Composer** 2.x
- **MySQL 8+ or MariaDB 10.4+** (InnoDB)
- **Node.js** 20+ and **npm** 10+

---

## Cloud Deployment (Full Laravel PHP Backend)

GitHub Pages only serves static HTML/CSS/JS files and cannot run PHP or a database. To deploy the **actual Laravel 13 application** (authentication, Admin XP review, proof uploads, onboarding task generator, and persistent database) for free:

### Option A: One-Click Deploy on Render (Free Tier — Docker + PostgreSQL)
This repository includes a production multi-stage [Dockerfile](Dockerfile) and [render.yaml](render.yaml) Blueprint that automatically provisions both the PHP 8.4 + Apache web service and a free managed PostgreSQL database, runs migrations, and seeds the instructor/demo accounts on first boot.

1. Click **[Deploy to Render](https://render.com/deploy?repo=https://github.com/AsherDeGuzman/QuestsBoard)** (or go to [dashboard.render.com](https://dashboard.render.com) → **New +** → **Blueprint** → select `AsherDeGuzman/QuestsBoard`).
2. Click **Apply** and wait ~3 minutes for the Docker build and initial seed to finish.
3. Open your live `.onrender.com` URL and sign in with `admin@questboard.test` / `AdminPass123!` or `alex@questboard.test` / `Password123!`.

### Option B: Railway / Any Docker Host
This repository also includes [railway.json](railway.json). Connect `AsherDeGuzman/QuestsBoard` in Railway, attach a MySQL or PostgreSQL service (`DATABASE_URL` / `MYSQL_URL` is auto-detected by `docker/entrypoint.sh`), and deploy.

---

## Installation & Setup

1. **Clone the repository and install dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your MySQL/MariaDB credentials:
   ```dotenv
   APP_NAME=QuestBoard
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=questboard
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. **Create the database**
   ```sql
   CREATE DATABASE questboard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. **Run migrations, seed demo data, and link storage**
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

5. **Build frontend assets**
   ```bash
   npm run build
   ```
   For live frontend development with HMR, run `npm run dev` in a separate terminal.

6. **Start the local development server**
   ```bash
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000` and sign in using the [Demo & Admin Accounts](#demo--admin-accounts) listed above (Admin: `admin@questboard.test` / `AdminPass123!`).

---

## Running Automated Tests

The test suite covers authentication, role & ownership authorization, validation, task completion idempotency, level boundary math, timezone-aware streaks, quest progress & one-time payouts, achievement unlocks, period-specific leaderboards, admin audit logging, and full page rendering under strict N+1 lazy-loading prevention (`Model::preventLazyLoading()`).

Run with default SQLite in-memory database:
```bash
php artisan test
# or
php vendor/bin/phpunit --testdox
```

Run against a dedicated MySQL/MariaDB testing database (`questboard_testing`):
```powershell
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='questboard_testing'; php vendor/bin/phpunit --testdox
```

Optional scheduled quest expiration command:
```bash
php artisan questboard:expire-quests
```

---

## Architecture Overview

- `app/Enums/` — Backed PHP enums (`UserRole`, `TaskStatus`, `TaskPriority`, `ProjectStatus`, `QuestPeriodType`, `QuestObjectiveType`, `QuestStatus`, `AchievementCriteriaType`).
- `app/Models/` — Eloquent models with strict `$fillable` protection (`role`, `is_active`, `total_xp` excluded from mass assignment) and eager-loadable relationships.
- `app/Policies/` & `app/Http/Middleware/` — `TaskPolicy`, `ProjectPolicy`, `CategoryPolicy`, `EnsureUserIsAdmin`, `EnsureUserIsActive`.
- `app/Http/Requests/` — Dedicated Form Request validation classes for every user and admin form.
- `app/Services/` — Focused domain services (`TaskCompletionService`, `XpService`, `LevelService`, `StreakService`, `QuestProgressService`, `AchievementService`, `LeaderboardService`, `PlatformSettingService`, `AuditLogService`).
- `app/Notifications/` — Database notifications (`LevelUpNotification`, `QuestCompletedNotification`, `AchievementUnlockedNotification`).
