# QuestBoard

> **Live Interactive Demo (GitHub Pages):** https://asherdeguzman.github.io/QuestsBoard/  
> *(Client-side `localStorage` demo with tasks, Kanban board, idempotent XP ledger, quests, achievements, leaderboard, Pip companion, ERD, and screenshots — see Installation below to run the full Laravel 13 + MySQL/MariaDB backend.)*

A gamified productivity and task-management web application built with **Laravel 13**, **MySQL/MariaDB**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, and **Chart.js**.

QuestBoard pairs dependable task and project management with an audited, transaction-safe XP ledger, deterministic leveling, timezone-aware streaks, daily/weekly quests, achievements, leaderboards with privacy opt-out, and an administrator console with audit logging.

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
   Visit `http://127.0.0.1:8000`.

---

## Local Demo Accounts

All demo accounts are seeded by `DatabaseSeeder` for local development only:

| Role | Display Name | Email | Password | Notes |
| --- | --- | --- | --- | --- |
| **Administrator** | Elena Vance | `admin@questboard.test` | `AdminPass123!` | Access to `/admin` console |
| **User (Primary Demo)** | Alex Rivera | `alex@questboard.test` | `Password123!` | Pre-seeded projects, tasks, streak, quests, achievements |
| **User** | Maya Lin | `maya@questboard.test` | `Password123!` | Active on leaderboard (`America/New_York`) |
| **User** | Daniel Okafor | `daniel@questboard.test` | `Password123!` | Active on leaderboard (`Europe/London`) |
| **User (Opted Out)** | Sofia Patel | `sofia@questboard.test` | `Password123!` | Opted out of public leaderboards |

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
