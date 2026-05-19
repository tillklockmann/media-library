# Implementation Plan: Image Gallery Web Application

**Branch**: `001-image-gallery` | **Date**: 2026-05-19 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `specs/001-image-gallery/spec.md`

## Summary

Build a single-user web gallery that lets the user organise images into a nested folder structure, upload images (with server-generated thumbnails), browse them in a thumbnail grid, view originals in a keyboard-navigable overlay with a slideshow, and curate cross-folder lists. Images are stored as static files on disk and served directly by the web server; metadata (folders, images, lists) lives in a relational database.

The application is built as a single Laravel project with a Vue 3 + Inertia.js front end. Heavy lifting is delegated to well-maintained libraries (Intervention Image for thumbnails, PhotoSwipe for the viewer/slideshow, a tree-helper package for folder moves) so the project owns only the domain logic.

## Technical Context

**Language/Version**: PHP 8.3, 8.4, or 8.5 (Laravel 13's supported range), JavaScript (ES2023) / Vue 3.4+

**Primary Dependencies**:
- **Backend**: Laravel 13.x (released 2026-03-17; current major), Inertia.js (Laravel adapter), intervention/image v3, staudenmeir/eloquent-eager-limit + staudenmeir/laravel-adjacency-list (recursive folder tree), Laravel queue worker (database driver)
- **Frontend**: Vue 3 + Vite, @inertiajs/vue3, PhotoSwipe v5 (lightbox / keyboard nav / slideshow), Tailwind CSS (utility styling — optional but conventional with Laravel/Inertia starter)
- **Tooling**: Composer, npm, Laravel Pint (PHP formatter), PHPStan/Larastan (static analysis), ESLint + Prettier (JS/Vue), PHPUnit (backend tests), Vitest + Vue Test Utils (frontend tests)

**Storage**:
- **Metadata**: SQLite (default for v1 — single file, zero ops, fully supported by Laravel). MySQL/PostgreSQL drop-in if scale demands it.
- **Image files**: Static files on the local filesystem under `storage/app/public/` (Laravel "public" disk), exposed via `php artisan storage:link` to `public/storage/`. Served directly by the web server, not via PHP.

**Testing**: PHPUnit feature + unit tests (Laravel test runner); Vitest for Vue component logic (lightbox keybindings, slideshow timer).

**Target Platform**: Self-hosted on a Linux server (PHP-FPM + Nginx/Apache) or local dev via `php artisan serve` + `npm run dev`. Latest two versions of modern evergreen desktop browsers.

**Project Type**: Web application — single Laravel project with an Inertia.js / Vue 3 client rendered in the same repository.

**Performance Goals** (mapped from spec SCs):
- Folder overview with up to 500 thumbnails: full grid visible within 3 s on typical broadband (SC-002). Achieved via static thumbnail files (~30–80 KB each) served by web server + HTTP/2 + lazy-loading.
- Open original in overlay: under 1 s for images up to 10 MB (SC-003). Achieved by pre-decoding next/prev in the viewer and streaming the original directly.
- Arrow-key navigation: < 200 ms perceived (SC-004). Achieved by pre-loading adjacent images in the lightbox.
- Folder rename/move for up to 1,000 images: under 5 s (SC-005). Move only mutates folder rows (no file moves on disk — files are addressed by image ID, not by folder path).

**Constraints**:
- Per-file upload limit 25 MB (FR-009); `upload_max_filesize` / `post_max_size` configured accordingly.
- Images stored as static files (user requirement) — no proxying through PHP for the hot path.
- Single-user (spec assumption) — no auth/permission model required for v1.

**Scale/Scope**: Personal-scale library — up to ~10,000 images, ~500 per folder, ~50 lists, arbitrary folder nesting. Single concurrent user; small handful of background queue jobs for thumbnail generation.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Plan compliance | Notes |
|-----------|-----------------|-------|
| I. Code Quality: Formatting & Linting | ✅ Pass | Laravel Pint (PHP), ESLint + Prettier (JS/Vue), all run in CI with `--check` and fail-on-warning. Larastan adds typed static analysis on top. |
| II. SOLID Design | ✅ Pass | Layered: thin Inertia controllers → service classes (`FolderService`, `ImageService`, `ListService`, `ThumbnailGenerator`) → Eloquent models. Image processing depends on a `ThumbnailGenerator` interface so the implementation (Intervention) is swappable (DIP). |
| III. DRY | ✅ Pass | Single source of truth for image validation rules (Form Request class reused by web + future API), thumbnail generation centralised in one service, folder-tree helpers from `staudenmeir/laravel-adjacency-list` rather than re-implemented. False-DRY avoided: page-specific Vue components are NOT abstracted into a "universal grid" until a second concrete user appears. |
| IV. KISS | ✅ Pass | SQLite for v1 (single file), adjacency-list folders (one `parent_id` column, recursive queries via library) instead of nested-set, Inertia instead of a separate REST API + SPA router, PhotoSwipe instead of building a custom lightbox. No new abstractions until a second use case demands them. |
| V. Core Functionality Test Coverage | ✅ Pass | PHPUnit feature tests cover each FR's happy path plus the key edge cases listed in the spec (rename conflict, move-into-descendant, duplicate filename, thumbnail-fail fallback, list reference cleanup). Vitest covers the lightbox key bindings and slideshow timer. CI blocks merge on failure. |

**Result**: No violations. Proceeding to Phase 0 research.

## Project Structure

### Documentation (this feature)

```text
specs/001-image-gallery/
├── plan.md              # This file
├── research.md          # Phase 0 — library/framework choices with rationale
├── data-model.md        # Phase 1 — entities, fields, relationships
├── quickstart.md        # Phase 1 — how to run locally and verify
├── contracts/           # Phase 1 — Inertia routes/props + JSON endpoints
│   ├── routes.md
│   └── inertia-props.md
└── checklists/
    └── requirements.md  # spec quality checklist (from /speckit-specify)
```

### Source Code (repository root)

Single Laravel project. The Vue front end lives under `resources/js/` and is built by Vite into `public/build/`. No separate `frontend/` directory.

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── FolderController.php
│   │   ├── ImageController.php
│   │   ├── ImageListController.php           # "List" entity (renamed to avoid PHP reserved-ish "List")
│   │   └── ImageListItemController.php
│   ├── Requests/
│   │   ├── StoreFolderRequest.php
│   │   ├── UpdateFolderRequest.php
│   │   └── UploadImagesRequest.php
│   └── Resources/                            # (only if a JSON API surface is added later)
├── Models/
│   ├── Folder.php
│   ├── Image.php
│   └── ImageList.php
├── Services/
│   ├── FolderService.php                     # create / rename / move / delete
│   ├── ImageService.php                      # upload, delete, list-membership cleanup
│   ├── ImageListService.php
│   └── Thumbnails/
│       ├── ThumbnailGenerator.php            # interface
│       └── InterventionThumbnailGenerator.php
├── Jobs/
│   └── GenerateThumbnail.php                 # queued; idempotent
└── Providers/

database/
├── migrations/
│   ├── 2026_05_19_000001_create_folders_table.php
│   ├── 2026_05_19_000002_create_images_table.php
│   ├── 2026_05_19_000003_create_image_lists_table.php
│   └── 2026_05_19_000004_create_image_list_items_table.php
├── factories/
└── seeders/

resources/
├── js/
│   ├── app.ts                                 # Inertia + Vue bootstrap
│   ├── Pages/
│   │   ├── Folders/Show.vue
│   │   ├── Lists/Index.vue
│   │   └── Lists/Show.vue
│   ├── components/
│   │   ├── FolderTree.vue
│   │   ├── ThumbnailGrid.vue
│   │   ├── UploadDropzone.vue
│   │   └── Lightbox.vue                       # thin wrapper over PhotoSwipe
│   └── lib/
│       └── photoswipe.ts
└── views/
    └── app.blade.php                          # Inertia root template

routes/
└── web.php                                    # all routes; Inertia-served pages + JSON sub-routes

tests/
├── Feature/                                   # HTTP-level tests (one per controller / FR group)
│   ├── FolderCrudTest.php
│   ├── FolderMoveTest.php
│   ├── ImageUploadTest.php
│   ├── ImageDeleteCascadeListsTest.php
│   ├── ImageListTest.php
│   └── ImageListMembershipTest.php
├── Unit/
│   ├── ThumbnailGeneratorTest.php
│   └── FolderServiceTest.php
└── Frontend/                                  # Vitest-driven Vue tests
    ├── Lightbox.spec.ts                       # arrow keys, escape, wrap-around
    └── Slideshow.spec.ts                      # interval, pause/resume

storage/app/public/
├── originals/                                 # <image-id>.<ext>
└── thumbnails/                                # <image-id>.jpg
```

**Structure Decision**: Single Laravel project, Vue 3 + Inertia.js rendered from the same repo (no separate frontend codebase). Selected because the spec is single-user and tightly coupled (no public API consumer, no native mobile client), so the cost of running two projects is unjustified (KISS). Inertia lets us keep Vue 3 components on the front end while using Laravel's controllers/Form Requests/validation as the single source of truth for HTTP-layer logic (DRY).

## Complexity Tracking

> No constitution violations — table intentionally empty.

| Violation | Why Needed | Simpler Alternative Rejected Because |
|-----------|------------|-------------------------------------|
| _(none)_  |            |                                     |
