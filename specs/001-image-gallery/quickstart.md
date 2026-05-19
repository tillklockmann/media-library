# Quickstart: Image Gallery Web Application

This guide gets a developer from a fresh clone to a running gallery in their browser, and provides a smoke-test checklist that exercises the spec's core user stories.

## Prerequisites

- PHP **8.3, 8.4, or 8.5** (Laravel 13's supported range) with extensions: `gd` (or `imagick`), `sqlite3`, `mbstring`, `fileinfo`, `xml`, `curl`.
- **Composer 2.x**.
- **Node.js 20+** and **npm 10+**.
- **Git**.

Verify:
```sh
php -v       # 8.3.x
composer -V  # 2.x
node -v      # v20.x
```

## First-time setup

```sh
# 1. Install PHP + JS dependencies
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Create SQLite database file (default DB driver)
touch database/database.sqlite

# 4. Run migrations (creates folders, images, image_lists, image_list_items
#    and seeds the single root folder)
php artisan migrate --seed

# 5. Wire up the public storage symlink (so /storage/... is served as static files)
php artisan storage:link
```

## Run the app

Three processes, each in its own terminal:

```sh
# Terminal 1 — PHP / Inertia / HTTP
php artisan serve              # http://127.0.0.1:8000

# Terminal 2 — Vite dev server (HMR for Vue components)
npm run dev

# Terminal 3 — Queue worker for thumbnail generation
php artisan queue:work --queue=default --tries=3
```

Open <http://127.0.0.1:8000>. The home page redirects into the root folder.

## Smoke test — exercises every P1/P2 user story from the spec

Run through these steps after a fresh setup; they cover User Stories 1–4 end to end.

### Story 1 — Organise photos into folders (P1)

1. In the root folder, click **New folder**, name it `Holiday 2025`, save. Confirm it appears in the folder tree.
2. Open `Holiday 2025`. Click **Upload images**, pick 3–5 JPEG/PNG files. Watch each entry move from "Processing…" to a real thumbnail (the queue worker generates thumbnails async).
3. Inside `Holiday 2025`, create a sub-folder `Iceland`. Confirm it appears nested under `Holiday 2025`.

### Story 2 — View and navigate full-size images (P1)

1. From the `Holiday 2025` overview, click any thumbnail. The original opens in a PhotoSwipe overlay.
2. Press **Right arrow**: the next image is shown. Press **Left arrow**: previous. From the last image, **Right arrow** wraps to the first (per Assumptions).
3. Click the **Play** control. Confirm the slideshow advances automatically. Pause and resume work.
4. Press **Escape**. The overlay closes.

### Story 3 — Reorganise folders (P2)

1. Rename `Holiday 2025` to `Trips 2025`. Confirm all images remain accessible in the renamed folder.
2. Create a new top-level folder `Archive`. **Move** `Trips 2025` under `Archive`. Confirm `Trips 2025` and its sub-folder `Iceland` both appear under `Archive`.
3. Try to rename `Trips 2025` to `Archive` (clashing with the parent). Expect an error message — uniqueness only applies within the same parent, so this should actually succeed; instead test by creating two siblings with the same name → expect rejection.
4. Try to move `Archive` into `Trips 2025` (its own descendant). Expect a clear error.

### Story 4 — Curate themed lists (P3)

1. Go to **Lists** → **New list**, name `Best of 2025`.
2. In a folder, click the **Add to list** action on a few thumbnails; pick `Best of 2025`. Repeat from a different folder.
3. Open `Best of 2025`. Confirm both folders' images appear together.
4. Click a thumbnail in the list. Confirm the same PhotoSwipe overlay + arrow-key + slideshow experience works.
5. Delete one of the original images from its folder. Open `Best of 2025` again — the image is gone from the list (cascade).

## Run the quality gates locally

The constitution requires formatting, linting, and tests to be green before merge.

```sh
# PHP — format check + static analysis + tests
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
php artisan test

# JS / Vue — lint + format check + component tests
npm run lint
npm run format:check
npm run test
```

A `composer.json` script and an `npm` script bundle these as `composer ci` and `npm run ci` respectively; CI runs both.

## Troubleshooting

| Symptom                                            | Cause / fix                                                                                                      |
|----------------------------------------------------|------------------------------------------------------------------------------------------------------------------|
| Thumbnails never appear (stuck on "Processing")    | The queue worker isn't running. Start `php artisan queue:work`. Check `storage/logs/laravel.log` for failures.   |
| `/storage/...` URLs return 404                     | Storage symlink missing. Run `php artisan storage:link`.                                                          |
| Upload fails with "The images.0 field must be a file" or size error | Check `php.ini` `upload_max_filesize` and `post_max_size` are ≥ 25 MB.                                            |
| `composer install` fails on `intervention/image`   | Missing `gd` or `imagick` PHP extension. Install via your distro's PHP package manager.                          |
| SQLite "unable to open database file"              | `touch database/database.sqlite` was skipped. Run it and re-run `php artisan migrate`.                            |
