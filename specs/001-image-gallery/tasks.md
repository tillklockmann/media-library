---
description: "Task list for Image Gallery Web Application (feature 001-image-gallery)"
---

# Tasks: Image Gallery Web Application

**Input**: Design documents from `/specs/001-image-gallery/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/

**Tests**: Test tasks are included. The project constitution (Principle V) mandates automated tests for core functionality, so each user story phase carries a small set of feature/unit/Vitest tests that exercise the FRs and edge cases that story owns.

**Organization**: Tasks are grouped by user story so each story can be implemented, tested, and demoed independently. The two `P1` stories together form the MVP.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Which user story this task belongs to (US1, US2, US3, US4); omitted for Setup, Foundational, and Polish phases.
- Every task lists the exact file path(s) it touches.

## Path Conventions

Single Laravel project at the repository root (per plan.md "Structure Decision"). Backend lives in `app/`, `database/`, `routes/`, `tests/`; frontend lives in `resources/js/`. No separate `frontend/` directory.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Bring up an empty Laravel + Vue 3 + Inertia project with linting, formatting, static analysis, CI, and the storage symlink.

- [X] T001 Bootstrap Laravel 13 into the repo root: run `composer create-project laravel/laravel:^13.0 tmp-laravel && rsync -a tmp-laravel/ ./ && rm -rf tmp-laravel`, preserving existing `CLAUDE.md`, `.specify/`, `.claude/`, and `specs/`. Commit `composer.json`, `composer.lock`, `artisan`, `bootstrap/`, `app/` (default skeleton), `config/`, `routes/`, `tests/` (default), `.env.example`. Update `.gitignore` if needed.
- [X] T002 [P] Install Inertia.js server adapter and starter scaffolding (verify the adapter version declares `laravel/framework ^13.0` support): `composer require inertiajs/inertia-laravel`, then `npm install @inertiajs/vue3 vue@^3.4 @vitejs/plugin-vue vite` and configure `vite.config.ts` for Laravel + Vue. Wire `resources/views/app.blade.php` with `@inertia` and `resources/js/app.ts` with `createInertiaApp`.
- [X] T003 [P] Install backend libraries identified in `research.md`: `composer require intervention/image staudenmeir/eloquent-eager-limit staudenmeir/laravel-adjacency-list` and register the Intervention service provider/config in `config/image.php`.
- [X] T004 [P] Install frontend libraries: `npm install photoswipe@^5 tailwindcss postcss autoprefixer` and configure Tailwind via `tailwind.config.js` + `postcss.config.js` + `resources/css/app.css`.
- [X] T005 [P] Configure Laravel Pint at `pint.json` (laravel preset) and add `composer.json` scripts: `"pint": "pint"`, `"pint:check": "pint --test"`.
- [X] T006 [P] Configure Larastan at `phpstan.neon` (level 6, paths: `app`, `database`, `tests`). Add composer script `"stan": "phpstan analyse"`.
- [X] T007 [P] Configure ESLint + Prettier for Vue 3 + TypeScript: add `.eslintrc.cjs`, `.prettierrc`, and npm scripts `"lint": "eslint . --max-warnings=0"`, `"format:check": "prettier --check ."`, `"format": "prettier --write ."`.
- [X] T008 [P] Install Vitest + @vue/test-utils + jsdom for frontend tests: `npm install -D vitest @vue/test-utils jsdom @testing-library/vue`. Add `vitest.config.ts` and npm script `"test": "vitest run"`.
- [X] T009 [P] Add CI workflow at `.github/workflows/ci.yml` running, in this order: `composer install`, `npm ci`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, `php artisan test`, `npm run lint`, `npm run format:check`, `npm run test`. Required for merge per Constitution Principle I & V.
- [X] T010 Configure SQLite as the default DB: copy `.env.example` to `.env`, set `DB_CONNECTION=sqlite`, run `touch database/database.sqlite`, `php artisan key:generate`, and `php artisan storage:link`.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Create the schema, models, queue infrastructure, and Inertia layout shell that every user story depends on.

**⚠️ CRITICAL**: No user story work begins until this phase is complete.

- [X] T011 Publish queue tables and enable database queue driver: `php artisan queue:table && php artisan queue:failed-table && php artisan migrate`. Set `QUEUE_CONNECTION=database` in `.env`.
- [X] T012 [P] Migration `database/migrations/2026_05_19_000001_create_folders_table.php`: `id`, `parent_id` (nullable FK self-cascade), `name` (string 255), `is_root` (boolean default false), unique index `(parent_id, name)`, index `(parent_id)`.
- [X] T013 [P] Migration `database/migrations/2026_05_19_000002_create_images_table.php`: `id`, `folder_id` (FK cascade), `original_filename`, `stored_filename`, `mime_type`, `byte_size`, `width` (nullable uint), `height` (nullable uint), `thumbnail_status` (enum), `thumbnail_stored_at` (nullable ts), `uploaded_at`, index `(folder_id, uploaded_at DESC)`, index `(thumbnail_status)`.
- [X] T014 [P] Migration `database/migrations/2026_05_19_000003_create_image_lists_table.php`: `id`, `name` (unique).
- [X] T015 [P] Migration `database/migrations/2026_05_19_000004_create_image_list_items_table.php`: `id`, `image_list_id` (FK cascade), `image_id` (FK cascade), `position` (uint), unique `(image_list_id, image_id)`, index `(image_list_id, position)`.
- [X] T016 [P] `app/Models/Folder.php` using Staudenmeir `HasRecursiveRelationships`; relations: `parent()`, `children()`, `images()`; scope `whereSibling(parent, name)`.
- [X] T017 [P] `app/Models/Image.php` with `folder()`, `lists()` (belongsToMany via `image_list_items`), enum cast for `thumbnail_status`.
- [X] T018 [P] `app/Models/ImageList.php` with `items()`, `images()` (belongsToMany via `image_list_items` with `position` pivot).
- [X] T019 [P] `app/Models/ImageListItem.php` (pivot model) with `imageList()`, `image()`.
- [X] T020 Seeder `database/seeders/RootFolderSeeder.php` inserts the single root row (`parent_id=null`, `name='/'`, `is_root=true`); register in `DatabaseSeeder.php`. Run `php artisan migrate --seed`.
- [X] T021 [P] Inertia shared props: register `HandleInertiaRequests` middleware (config flash + folder_tree shared prop). Edit `bootstrap/app.php` and `app/Http/Middleware/HandleInertiaRequests.php`.
- [X] T022 [P] Inertia bootstrap on the client: `resources/js/app.ts` wires `createInertiaApp` with the Vue 3 plugin, default layout, and `resources/views/app.blade.php` root template includes `@vite(['resources/css/app.css','resources/js/app.ts'])`.
- [X] T023 [P] App shell layout `resources/js/Layouts/AppLayout.vue`: header, folder-tree sidebar slot, main content slot, flash banner. (FolderTree component itself is built in US1.)

**Checkpoint**: Schema migrated and seeded, models exist, queue runs, Inertia renders an empty layout. User story phases can now begin.

---

## Phase 3: User Story 1 — Organise Photos into Folders (Priority: P1) 🎯 MVP

**Goal**: A user can create a (possibly nested) folder, upload images into it, and see the folder overview render their thumbnails (FR-001, FR-005, FR-007–FR-011, FR-013–FR-015).

**Independent Test**: Create a folder, upload 3–5 JPEGs into it, navigate to the folder, see thumbnails appear (after the queue worker has run). Matches the spec's User Story 1 acceptance scenarios.

### Tests for User Story 1 ⚠️ Write first; expect them to FAIL before implementation

- [X] T024 [P] [US1] Feature test `tests/Feature/FolderCrudTest.php`: create root child, create sub-folder, reject duplicate sibling name, reject root rename.
- [X] T025 [P] [US1] Feature test `tests/Feature/ImageUploadTest.php`: happy upload (jpg/png), reject `.txt`, reject 30 MB file, two files with same original name both stored, `thumbnail_status` transitions `pending → ready` after `Bus::fake()` job runs.
- [X] T026 [P] [US1] Unit test `tests/Unit/ThumbnailGeneratorTest.php`: generate thumb from a fixture JPEG ≤400 px on longest edge, preserves aspect ratio; failure on a corrupt blob raises a specific exception.
- [X] T027 [P] [US1] Unit test `tests/Unit/FolderServiceTest.php`: create child of parent; sibling name collision throws `FolderNameTakenException`.

### Implementation for User Story 1

- [X] T028 [US1] `app/Http/Requests/StoreFolderRequest.php` — rules per `contracts/routes.md` (parent_id exists; name max 255, no slashes; unique within sibling set).
- [X] T029 [US1] `app/Http/Requests/UploadImagesRequest.php` — `images: required|array|min:1`; `images.*: file|mimes:jpeg,png,gif,webp|max:25600`.
- [X] T030 [US1] `app/Services/FolderService.php::create(Folder $parent, string $name)` — persist + return; throw on collision.
- [X] T031 [P] [US1] `app/Services/Thumbnails/ThumbnailGenerator.php` — interface (`generate(string $sourcePath, string $destinationPath, int $maxEdgePx): void`).
- [X] T032 [P] [US1] `app/Services/Thumbnails/InterventionThumbnailGenerator.php` — implementation using Intervention v3; bind interface in `app/Providers/AppServiceProvider.php`.
- [X] T033 [US1] `app/Jobs/GenerateThumbnail.php` — queued, idempotent; on success writes `storage/app/public/thumbnails/<image-id>.jpg`, sets `thumbnail_status='ready'`, `thumbnail_stored_at=now()`, populates `width`/`height` if not already set; on permanent failure sets `thumbnail_status='failed'` (FR-011).
- [X] T034 [US1] `app/Services/ImageService.php::upload(Folder $folder, UploadedFile[] $files)` — for each file: persist `Image` row (status=pending), move file to `storage/app/public/originals/<image-id>.<ext>`, dispatch `GenerateThumbnail`.
- [X] T035 [US1] `app/Http/Controllers/FolderController.php` — `root()` (redirect to root folder show), `show(Folder $folder)` (returns Inertia `Folders/Show` with props per `contracts/inertia-props.md`), `store(StoreFolderRequest $r)`.
- [X] T036 [US1] `app/Http/Controllers/ImageController.php` — `store(Folder $folder, UploadImagesRequest $r, ImageService $svc)`, `status(Image $image)` returning JSON per contract.
- [X] T037 [US1] Routes in `routes/web.php`: `GET /`, `GET /folders/{folder}`, `POST /folders`, `POST /folders/{folder}/images`, `GET /images/{image}/status`. Register route model binding for `Folder` and `Image`.
- [X] T038 [US1] Page `resources/js/Pages/Folders/Show.vue` — breadcrumbs, sub-folder cards (with image_count badge), thumbnail grid, "New folder" action, "Upload images" action; reads typed props from `contracts/inertia-props.md`.
- [X] T039 [P] [US1] Component `resources/js/components/FolderTree.vue` — render the shared `folder_tree` prop in the sidebar, expand/collapse, link to folder show.
- [X] T040 [P] [US1] Component `resources/js/components/ThumbnailGrid.vue` — grid with lazy-loaded `<img>` tags, pending placeholder + polling of `/images/{id}/status` every 2 s until `ready` or `failed`, failed-state badge.
- [X] T041 [P] [US1] Component `resources/js/components/UploadDropzone.vue` — drag-drop + multi-file input, posts to `images.store` with progress per file, partial success allowed.

**Checkpoint**: User Story 1 ships. Folders can be created, images uploaded, thumbnails appear after queue work. Tests in T024–T027 are green.

---

## Phase 4: User Story 2 — View and Navigate Full-Size Images (Priority: P1, completes MVP)

**Goal**: Click a thumbnail → original opens in an overlay with keyboard arrows for prev/next, Escape to close, and a slideshow (FR-016–FR-020).

**Independent Test**: From a folder with multiple images, click a thumbnail, navigate with arrow keys, wrap at the end, start/pause/resume the slideshow, close with Escape.

### Tests for User Story 2 ⚠️ Write first; expect them to FAIL

- [X] T042 [P] [US2] Vitest `tests/Frontend/Lightbox.spec.ts` — arrow-right advances index, arrow-left retreats, wrap from last → first, Escape closes (emits `close`).
- [X] T043 [P] [US2] Vitest `tests/Frontend/Slideshow.spec.ts` — starting the slideshow advances at the configured interval (use `vi.useFakeTimers`), pause halts the timer, resume continues, stopping resets state.

### Implementation for User Story 2

- [X] T044 [US2] `resources/js/lib/photoswipe.ts` — thin helper that imports PhotoSwipe, configures arrow-key nav and slideshow autoplay interval (default 4 s, configurable), exposes `openLightbox(slides, startIndex)`.
- [X] T045 [US2] Component `resources/js/components/Lightbox.vue` — Vue wrapper that maps the folder/list images (excluding `pending`/`failed`) to PhotoSwipe slides (per `PhotoSwipeSlide` contract), opens the lightbox on click, emits `close` for parent-side cleanup.
- [X] T046 [US2] Integrate `Lightbox` into `Folders/Show.vue` — clicking a thumbnail opens the lightbox with the current folder's ready images, starting at the clicked index. Slideshow controls visible in the PhotoSwipe UI bar.
- [X] T047 [US2] Pre-load adjacent images: in `Lightbox.vue`, hint browser via `<link rel="prefetch">` or in-memory `Image()` for the slides at `current ± 1` to satisfy SC-004 (< 200 ms advance).

**Checkpoint** — MVP complete. The two P1 stories together deliver "create folders, upload, view originals with keyboard + slideshow". Demo-able.

---

## Phase 5: User Story 3 — Reorganise Folders (Priority: P2)

**Goal**: Rename folders, move folders (with all sub-folders + images), and delete folders with confirmation (FR-002, FR-003, FR-004, FR-005, FR-006).

**Independent Test**: Rename a folder and confirm content is intact; move a folder (with sub-folders + images) under a new parent; attempt to move a folder into its own descendant and see a clear rejection; delete a non-empty folder behind a confirmation.

### Tests for User Story 3 ⚠️ Write first; expect them to FAIL

- [ ] T048 [P] [US3] Feature test `tests/Feature/FolderMoveTest.php` — move folder with sub-folder + image, reject self-into-descendant, reject sibling-name collision after move, reject root move.
- [ ] T049 [P] [US3] Feature test `tests/Feature/FolderDeleteTest.php` — delete with confirmation flag removes folder + descendant folders + descendant images + their list_items (DB cascade).

### Implementation for User Story 3

- [ ] T050 [US3] `app/Http/Requests/UpdateFolderRequest.php` — name + parent_id rules; custom rule `NotOwnDescendant` for `parent_id`.
- [ ] T051 [US3] `app/Services/FolderService.php::rename(Folder $f, string $name)` and `::move(Folder $f, Folder $newParent)`; descendant check via Staudenmeir `descendants()`.
- [ ] T052 [US3] `app/Services/FolderService.php::delete(Folder $f, bool $confirm)` — refuse without `confirm=true` for non-empty folders; rely on FK cascade for descendants.
- [ ] T053 [US3] `app/Http/Controllers/FolderController.php::update(UpdateFolderRequest)` and `::destroy(Folder)` — wire to service methods; return Inertia redirect with flash.
- [ ] T054 [US3] Add routes `PATCH /folders/{folder}` and `DELETE /folders/{folder}` to `routes/web.php`.
- [ ] T055 [P] [US3] Component `resources/js/components/ConfirmDialog.vue` — reusable confirm modal (used by delete actions here and in US4).
- [ ] T056 [US3] Folder rename + move + delete UI in `resources/js/components/FolderTree.vue` and `resources/js/Pages/Folders/Show.vue` — context-menu actions; move uses a target-folder picker that disallows selecting the current folder or any of its descendants client-side as well (server is authoritative).

**Checkpoint**: User Story 3 ships. Users can rename, move, and delete folders safely.

---

## Phase 6: User Story 4 — Curate Themed Lists (Priority: P3)

**Goal**: Create named lists, add/remove images to them across folders, browse a list with the same viewer/slideshow, and have list memberships automatically cleaned up when an image is deleted (FR-021–FR-026, FR-025).

**Independent Test**: Create "Best of 2025", add images from two different folders, open the list, browse with the same overlay/arrow/slideshow, remove one image (original stays), delete an original from its folder and see it vanish from the list.

### Tests for User Story 4 ⚠️ Write first; expect them to FAIL

- [ ] T057 [P] [US4] Feature test `tests/Feature/ImageListTest.php` — create / rename / delete list, reject duplicate name, delete list leaves underlying images intact.
- [ ] T058 [P] [US4] Feature test `tests/Feature/ImageListMembershipTest.php` — add image, idempotent re-add (unique constraint), remove image from list, cross-folder list assembly.
- [ ] T059 [P] [US4] Feature test `tests/Feature/ImageDeleteCascadeListsTest.php` — deleting an image cascades to `image_list_items` (FR-025) and removes original + thumbnail files.

### Implementation for User Story 4

- [ ] T060 [US4] `app/Http/Requests/StoreImageListRequest.php`, `UpdateImageListRequest.php`, `StoreImageListItemRequest.php` — rules per `contracts/routes.md`.
- [ ] T061 [US4] `app/Services/ImageListService.php` — `create`, `rename`, `delete`, `addImage`, `removeImage`. Use the DB unique constraint for idempotent add.
- [ ] T062 [US4] `app/Observers/ImageObserver.php::deleting()` — remove original + thumbnail files from disk; DB cascade handles `image_list_items` and folder `images`. Register observer in `AppServiceProvider`.
- [ ] T063 [US4] `app/Http/Controllers/ImageListController.php` — `index`, `store`, `show`, `update`, `destroy`.
- [ ] T064 [US4] `app/Http/Controllers/ImageListItemController.php` — `store(ImageList $list)`, `destroy(ImageList $list, Image $image)`.
- [ ] T065 [US4] Add routes for lists: `GET /lists`, `POST /lists`, `GET /lists/{list}`, `PATCH /lists/{list}`, `DELETE /lists/{list}`, `POST /lists/{list}/images`, `DELETE /lists/{list}/images/{image}` in `routes/web.php`.
- [ ] T066 [US4] Page `resources/js/Pages/Lists/Index.vue` — list cards with cover thumb, image_count, "New list" action; props per `contracts/inertia-props.md`.
- [ ] T067 [US4] Page `resources/js/Pages/Lists/Show.vue` — reuses `ThumbnailGrid` and `Lightbox`; per-item subtitle "from folder X", remove-from-list action.
- [ ] T068 [P] [US4] "Add to list" action on thumbnails in `resources/js/Pages/Folders/Show.vue` — list picker fed by the page's `available_lists` prop, posts to `lists.images.store`.
- [ ] T069 [US4] DELETE / cleanup endpoint for individual images (`DELETE /images/{image}`): controller method on `ImageController`, route, and confirm UI — used by both Folders and Lists views.

**Checkpoint**: All four user stories shippable independently. Constitution Principle V test coverage now spans every FR group.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Tighten quality gates, performance, and developer experience after all stories ship.

- [ ] T070 [P] Write `README.md` at the repo root: project overview, links to `specs/001-image-gallery/spec.md`, `plan.md`, `.specify/memory/constitution.md`, and `specs/001-image-gallery/quickstart.md`.
- [ ] T071 [P] Add CI badge + branch protection note to `README.md`.
- [ ] T072 [P] Empty-state polish in `resources/js/Pages/Folders/Show.vue` and `resources/js/Pages/Lists/Show.vue` per FR-015 (CTA copy for "no folders / no images").
- [ ] T073 [P] Error-page polish for 404 (folder, image, list) and validation flash banner styling in `resources/js/Layouts/AppLayout.vue`.
- [ ] T074 Performance pass against SC-002: seed 500 images into one folder, measure folder overview render; add `loading="lazy"` and `decoding="async"` to `<img>` tags if missing; verify HTTP/2 + cache headers in the local dev nginx/apache (or `php artisan serve`).
- [ ] T075 Run the `specs/001-image-gallery/quickstart.md` smoke test end-to-end on a clean checkout; fix any drift between the doc and reality.
- [ ] T076 Larastan clean-up pass: resolve any remaining issues at level 6 (raise to level 7 if cheap).
- [ ] T077 Final `composer ci` + `npm run ci` run; ensure CI is green on the feature branch before merging.

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: no dependencies; T001 must complete before any other Phase 1 task (others depend on the Laravel skeleton existing). T002–T009 are largely parallel after T001. T010 depends on T001.
- **Phase 2 (Foundational)**: depends on Phase 1. T011 depends on T010 (DB exists). T012–T015 (migrations) are parallel and run on the same DB. T016–T019 (models) are parallel and depend on their respective migrations (T012–T015). T020 (root seeder) depends on T012 + T016. T021–T023 (Inertia layout shell) are parallel and depend on T002.
- **Phase 3 (US1)**: depends on Phase 2. **MVP** can stop after Phase 3 if the user wants the bare "organise + see thumbs" slice, but Phase 4 (US2 — also P1) is needed for the full MVP "see originals" experience.
- **Phase 4 (US2)**: depends on Phase 2; reads images from US1's data but can be coded in parallel with later parts of US1 (the viewer is pure frontend over data the contracts already define).
- **Phase 5 (US3)** and **Phase 6 (US4)**: depend on Phase 2; both build on US1 data shape but are functionally independent of each other.
- **Phase 7 (Polish)**: depends on all included user stories.

### User Story Dependencies

- **US1 (P1)**: foundational only.
- **US2 (P1)**: foundational only; reads the same `images` table as US1 and consumes the same `Folders/Show` props.
- **US3 (P2)**: foundational only; touches the folder model that US1 also touches, but only adds methods/endpoints (no schema change).
- **US4 (P3)**: foundational only; depends on US1's image upload only to have something to add to a list — but the data model is in place from Phase 2, so US4 can be implemented before any user has actually uploaded.

### Within Each User Story

- Tests (T024–T027 for US1, T042–T043 for US2, T048–T049 for US3, T057–T059 for US4) MUST be written first and MUST fail before implementation lands.
- Form Requests → Services → Controllers → Routes → Vue pages/components is the recommended order within a story.

### Parallel Opportunities

- Phase 1: T002–T009 after T001 (8 tasks parallel).
- Phase 2: all four migrations T012–T015 parallel; all four models T016–T019 parallel; Inertia shell T021–T023 parallel.
- Within US1: all four tests (T024–T027) parallel; UI components (T039–T041) parallel; thumbnail interface + implementation (T031–T032) parallel.
- Within US2: both Vitest specs (T042–T043) parallel.
- Within US3: both feature tests (T048–T049) parallel.
- Within US4: all three feature tests (T057–T059) parallel.
- Polish: T070–T073 parallel.

---

## Parallel Example: User Story 1

```bash
# Tests first — write and confirm RED:
Task: "Feature test FolderCrudTest in tests/Feature/FolderCrudTest.php"        # T024
Task: "Feature test ImageUploadTest in tests/Feature/ImageUploadTest.php"      # T025
Task: "Unit test ThumbnailGeneratorTest in tests/Unit/ThumbnailGeneratorTest.php"  # T026
Task: "Unit test FolderServiceTest in tests/Unit/FolderServiceTest.php"        # T027

# UI components later — independent files:
Task: "Component FolderTree.vue in resources/js/components/FolderTree.vue"             # T039
Task: "Component ThumbnailGrid.vue in resources/js/components/ThumbnailGrid.vue"       # T040
Task: "Component UploadDropzone.vue in resources/js/components/UploadDropzone.vue"     # T041
```

---

## Implementation Strategy

### MVP First (Phases 1 → 2 → 3 → 4)

Both `P1` stories are required for a credible MVP — without US2 the user can upload images but never view them at full size, and without US1 there is nothing to view. Plan:

1. Complete Phase 1 (Setup) — Laravel + Vue + Inertia + CI green.
2. Complete Phase 2 (Foundational) — schema, models, Inertia shell.
3. Complete Phase 3 (US1) — folder CRUD, upload, thumbnails. Demo "I can organise photos".
4. Complete Phase 4 (US2) — overlay, arrow keys, slideshow. Demo "I can view photos". **MVP**.

### Incremental Delivery

1. After MVP: add Phase 5 (US3 — reorganise) → demo rename/move/delete.
2. Add Phase 6 (US4 — lists) → demo cross-folder curation.
3. Phase 7 polish before final release.

### Parallel Team Strategy

After Phase 2 ships, the four story phases are independent enough that two developers could split:

- Dev A: US1 → US3 (folder + organise track).
- Dev B: US2 → US4 (viewer + lists track).

Both tracks merge cleanly because they share contracts (`contracts/inertia-props.md`) but write to disjoint files.

---

## Notes

- `[P]` tasks touch different files and have no in-phase dependencies on incomplete tasks.
- Every story carries its own tests so each phase ends green-on-its-own (Constitution V).
- Verify each story's tests fail before implementing; commit per logical group (per Constitution Governance).
- Drop into `php artisan tinker` after T020 to confirm the root folder exists; this catches setup drift early.
- The on-disk file naming (`<image-id>.<ext>`) is the linchpin of fast folder rename/move (SC-005) — do not change it without revisiting that performance target.
