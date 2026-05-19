# Phase 0 Research: Image Gallery Web Application

This document records the technology, framework, and library choices for the image gallery, along with the alternatives considered and the rationale for each pick. The user explicitly asked us to "see if there are libraries that are already giving us valuable functionality out of the box", so the table of contents is organised around capabilities, not files.

The recurring tie-breaker is the project constitution: SOLID, DRY, KISS, automated quality gates, and tests for core functionality.

## 1. Server-side framework

- **Decision**: **Laravel 13.x** on PHP 8.3 / 8.4 / 8.5.
- **Rationale**: Laravel 13 is the current stable major (released 2026-03-17, bug fixes through Q3 2027, security through 2028-03-17). It provides batteries-included filesystem abstraction (disks for local/cloud), queues (for async thumbnail generation), form-request validation, Eloquent ORM, migrations, route model binding, CSRF, file uploads, and CLI tooling. Strong fit for a self-hosted single-user app.
- **Why not Laravel 11**: security support ended 2026-03-12 — a greenfield project today must not start on a version that's already out of support.
- **Why not Laravel 12**: still supported (bug fixes through 2026-08-13, security through 2027-02-24), so it's a safe fallback if a critical dependency lags behind on Laravel 13. As of writing, the dependencies in this project (intervention/image v3, Inertia Laravel adapter, staudenmeir adjacency-list, Pint, Larastan) all support Laravel 13, so there's no reason to drop back.
- **Alternatives considered**:
  - *Symfony 7*: equally capable, but heavier per-feature wiring (more boilerplate for the same functionality). The user said either PHP framework is acceptable and Laravel is closer to a turnkey solution for this scope.
  - *Plain PHP*: rejected — we'd reinvent routing, validation, ORM, queue runner. Violates KISS at the project level (KISS ≠ "no frameworks"; it means avoid hand-rolling commodity infrastructure).
  - *Node.js / Express / NestJS*: rejected — the user prefers PHP. We'd lose Laravel's filesystem + queue + validation ergonomics with no offsetting benefit.

## 2. Front-end framework & integration

- **Decision**: **Vue 3 + Inertia.js (Laravel adapter)**, bundled with **Vite**.
- **Rationale**: Inertia turns Laravel controllers into Vue page renderers — the controller returns props to a Vue component, no separate REST API or client-side router is needed. We keep Laravel's validation/CSRF/route model binding as the single source of truth (DRY), and we keep Vue 3 components for interactive views (thumbnail grid, lightbox, folder tree). Vite is the Laravel-default bundler, with sub-second HMR.
- **Alternatives considered**:
  - *Vue SPA + separate REST API*: cleaner separation, but doubles the surface area (auth, CSRF, OpenAPI, client router) for a single-user app. Violates KISS for v1. Easy to migrate to later if a public API is needed.
  - *Livewire (server-rendered components)*: stays in PHP-land, but slideshow + arrow-key navigation + drag-to-upload feel native in JS — Livewire wire-events for these interactions are awkward.
  - *No JS framework, vanilla JS only*: viable, but we'd hand-roll a reactive viewer / state for the lightbox. PhotoSwipe + Vue is less code than vanilla + manual DOM wiring.

## 3. Image processing & thumbnail generation

- **Decision**: **intervention/image v3** (PHP) called from a queued **GenerateThumbnail** job.
- **Rationale**: De facto PHP image library. Handles JPEG/PNG/GIF/WebP, EXIF rotation, resizing with aspect preservation, and exposes both GD and Imagick drivers. v3 is the current stable line and has cleaner API surface than v2. Running it in a Laravel queue job keeps uploads fast (FR-010) and lets failures be retried automatically (FR-011). The job is idempotent (writes `<image-id>.jpg`), so re-runs are safe.
- **Alternatives considered**:
  - *spatie/laravel-medialibrary*: comprehensive — covers uploads, conversions, collections. Rejected for v1: it's a large dependency that adds its own model/table layer and conversion-on-demand model that doesn't quite line up with our "static files, generated once, served by web server" requirement. Worth revisiting if media needs grow.
  - *spatie/image*: thin wrapper over Imagick/GD. Comparable to Intervention but smaller community.
  - *Shell out to ImageMagick/`vips`*: faster for huge batches, but adds an OS dependency and a process-spawn boundary. YAGNI at this scale.

## 4. Lightbox / overlay / slideshow / keyboard navigation

- **Decision**: **PhotoSwipe v5** (MIT-licensed, framework-agnostic JS library), wrapped in a thin Vue component.
- **Rationale**: Out of the box covers:
  - Click thumbnail → original opens in full-screen overlay (FR-016).
  - Arrow keys → next / previous (FR-017).
  - Escape → close (FR-018).
  - Built-in slideshow / autoplay with configurable interval, plus pause/resume (FR-019, FR-020).
  - Pinch/swipe on touch (bonus for mobile, future-proofing).
  - Accessibility — focus trap, ARIA, no-JS fallback.

  Using PhotoSwipe is the single biggest "library gives valuable functionality" payoff in the project; building this from scratch would be a multi-week effort with poor UX defaults.
- **Alternatives considered**:
  - *lightGallery*: feature-rich but its slideshow / advanced features are behind a paid license — non-starter.
  - *vue-easy-lightbox*: Vue-native, but thinner feature set (no built-in slideshow controls of the same depth).
  - *Custom*: rejected on KISS — we'd reinvent focus management, keyboard handling, accessibility, swipe, and zoom.

## 5. Folder tree (nested folders, move-with-children)

- **Decision**: **Adjacency list** (`folders.parent_id`) + **staudenmeir/laravel-adjacency-list** for recursive queries.
- **Rationale**: Adjacency list is the simplest possible tree representation — one nullable foreign key column. The Staudenmeir package adds Eloquent traits for recursive descendants / ancestors via SQL recursive CTEs (supported by SQLite, MySQL 8+, PostgreSQL), so the "move folder and all its contents" operation is a single `parent_id` update on the moved row (images travel via their `folder_id`, no file moves needed). Cycle prevention (FR-004) is a single ancestor-set check before saving the new parent. Uniqueness within parent (FR-005) is a composite unique index `(parent_id, name)`.
- **Alternatives considered**:
  - *Nested set model*: O(1) descendant query, but every insert/move rewrites large ranges of `lft`/`rgt`. Overkill for this scale and adds index-maintenance complexity. Violates KISS.
  - *Materialised path*: simple too, but renames cascade through every descendant row. Adjacency list moves are cheaper.
  - *Closure table*: best raw query performance, but requires a maintained join table and triggers/hooks on every move. YAGNI.

## 6. Static file storage & serving

- **Decision**: Laravel `public` filesystem disk → `storage/app/public/{originals,thumbnails}/` → symlinked to `public/storage/` via `php artisan storage:link`. Web server (Nginx/Apache) serves these files directly; PHP never touches the byte stream on read.
- **Rationale**: Matches the user requirement ("images stored as static files") literally. PHP only writes during upload + thumbnail generation; reads are direct from the web server, which gives us free HTTP/2, range requests, ETag/Last-Modified caching, and zero PHP overhead per image. Files are named `<image-id>.<ext>` so renaming or moving folders never touches the filesystem.
- **Alternatives considered**:
  - *Serve originals through a PHP controller (e.g. to enforce auth)*: rejected — we are single-user and the user explicitly wants static files. Adds PHP round-trip per image, blowing SC-002 and SC-003.
  - *Object storage (S3/MinIO)*: out of scope for v1 (KISS / YAGNI). The `public` disk is swappable to `s3` in Laravel without code changes if we ever need it.

## 7. Database

- **Decision**: **SQLite** for v1 (file at `database/database.sqlite`).
- **Rationale**: Single-user, single-host application — there is no concurrent-write contention to worry about. Zero-ops (no daemon), one file to back up, fully supported by Laravel and by Staudenmeir's adjacency-list package (recursive CTEs). Switching to MySQL or PostgreSQL is a `.env` change.
- **Alternatives considered**:
  - *MySQL / PostgreSQL*: more robust at scale, but for a single user it's a daemon to install and operate — KISS violation for v1.

## 8. Background queue

- **Decision**: Laravel queue with the **`database`** driver, run by `php artisan queue:work`.
- **Rationale**: Adds no infra dependency (uses the existing DB), perfectly adequate throughput for "one user uploading a batch of photos at a time". Failed thumbnail jobs are retried automatically, and a permanent failure leaves the original image intact and the UI shows a placeholder (FR-011).
- **Alternatives considered**:
  - *Sync (no queue)*: simpler but a 25 MB image resize blocks the upload response. Rejected.
  - *Redis-backed queue*: faster, but introduces Redis. YAGNI.

## 9. Linting, formatting, static analysis (Constitution I)

- **Decision**:
  - PHP: **Laravel Pint** (formatter, opinionated Laravel-flavoured PHP-CS-Fixer preset) + **Larastan** (PHPStan with Laravel extensions, level 6 to start).
  - JS/Vue: **ESLint** with `@vue/eslint-config-typescript` + **Prettier** for formatting.
  - All run in CI as `--check` / `--no-fix`; warnings are treated as errors.
- **Rationale**: Required by the constitution; these tools are the de facto choices in the Laravel+Vue ecosystem with zero hand-rolled config.
- **Alternatives considered**: PHP-CS-Fixer directly (Pint wraps it with a sane preset, less config); StandardJS (overlap with Prettier; the latter is better at formatting and pairs better with ESLint).

## 10. Tests (Constitution V)

- **Decision**:
  - PHP: **PHPUnit** via Laravel's test runner. Feature tests at the HTTP layer (one per controller / FR group), unit tests for services where logic warrants it.
  - JS: **Vitest** + **@vue/test-utils** for the lightbox key bindings, slideshow timer, and any non-trivial component logic.
- **Rationale**: Constitution requires happy-path + one edge-case test per public core module. PHPUnit + Vitest are the default tools — no friction. Pest is a popular PHPUnit wrapper; we stick with vanilla PHPUnit to avoid a personal-taste dependency.
- **Coverage focus (not 100%)**:
  - FR-001..006 (folder CRUD, rename collision, move-into-descendant, delete-confirm).
  - FR-007..013 (upload happy path + invalid format + oversize + duplicate filename + thumbnail-fail fallback).
  - FR-021..026 (list CRUD + image add/remove + image-delete cascade to lists).
  - Frontend: arrow-key navigation wraps; Escape closes; slideshow advances on interval; slideshow pause/resume.

## 11. Out of scope for v1 (explicitly deferred)

The following are not required by the spec and are deferred to keep v1 simple (KISS):

- Multi-user accounts, sharing, ACLs.
- HEIC / RAW / video.
- Cloud object storage backends.
- Chunked / resumable uploads (single 25 MB cap is enough).
- Image editing (crop, rotate beyond EXIF, filters).
- Search / tagging / facial recognition.
- Public links / embed codes.

Each can be added later without restructuring; the architecture does not preclude any of them.
