# Phase 1 Data Model: Image Gallery Web Application

All tables live in the v1 default SQLite database. Identifiers are `BIGINT UNSIGNED` auto-increment unless noted. Timestamps (`created_at`, `updated_at`) are added by every Laravel migration and omitted from the field tables for brevity.

## Overview

```text
folders (tree, adjacency list)
   │ 1
   │
   │ *
images ──────── * image_list_items * ──────── image_lists
```

- `folders` is a tree via a self-referencing `parent_id`. A single virtual root row (`id=1, parent_id=NULL, name='/', is_root=true`) is inserted by a seeder; every other folder has a non-null `parent_id`.
- `images` belong to exactly one folder (`folder_id`).
- `image_lists` are independent of the folder tree and contain images through the `image_list_items` join table.

---

## `folders`

Represents a node in the folder tree.

| Field        | Type                 | Constraints                                         | Notes                                          |
|--------------|----------------------|-----------------------------------------------------|------------------------------------------------|
| `id`         | bigint unsigned PK   |                                                     |                                                |
| `parent_id`  | bigint unsigned FK   | nullable; references `folders.id` on delete cascade | NULL only for the single root row              |
| `name`       | string(255)          | not null                                            | User-visible folder name                       |
| `is_root`    | boolean              | not null, default false                             | Exactly one row has `true`                     |
| `created_at` | timestamp            |                                                     |                                                |
| `updated_at` | timestamp            |                                                     |                                                |

**Indexes / constraints**:
- `UNIQUE (parent_id, name)` — enforces FR-005 (no duplicate sibling names).
- `INDEX (parent_id)` — supports tree queries.
- `CHECK (id != parent_id)` — enforced in application + DB where supported.

**Application-level invariants**:
- A folder MAY NOT be moved into itself or any of its descendants (FR-004). Enforced in `FolderService::move()` by walking ancestors of the new parent and rejecting if the folder ID appears.
- The root folder cannot be renamed, moved, or deleted (`is_root = true` short-circuits all three operations).

**State transitions**: none beyond create / rename / move / delete.

---

## `images`

Represents a single uploaded image. Original and thumbnail are persisted on the local filesystem; this table is the metadata index.

| Field                  | Type                | Constraints                                              | Notes                                                                 |
|------------------------|---------------------|----------------------------------------------------------|-----------------------------------------------------------------------|
| `id`                   | bigint unsigned PK  |                                                          |                                                                       |
| `folder_id`            | bigint unsigned FK  | not null; references `folders.id` on delete cascade      | Image lives in exactly one folder.                                    |
| `original_filename`    | string(255)         | not null                                                 | As uploaded by the user; displayed to the user.                       |
| `stored_filename`      | string(64)          | not null                                                 | `<id>.<ext>` — actual file on disk under `storage/app/public/originals/`. |
| `mime_type`            | string(64)          | not null                                                 | One of `image/jpeg`, `image/png`, `image/gif`, `image/webp` (FR-008). |
| `byte_size`            | bigint unsigned     | not null                                                 | Validated against per-file limit at upload (FR-009).                  |
| `width`                | integer unsigned    | nullable                                                 | Populated after upload (from Intervention).                           |
| `height`               | integer unsigned    | nullable                                                 | Populated after upload.                                               |
| `thumbnail_status`     | enum                | `pending` \| `ready` \| `failed`; default `pending`      | Drives the overview UI (FR-011).                                      |
| `thumbnail_stored_at`  | timestamp           | nullable                                                 | Set when the thumbnail file is written.                               |
| `uploaded_at`          | timestamp           | not null                                                 |                                                                       |
| `created_at`           | timestamp           |                                                          |                                                                       |
| `updated_at`           | timestamp           |                                                          |                                                                       |

**Indexes**:
- `INDEX (folder_id, uploaded_at DESC)` — default ordering of a folder overview.
- `INDEX (thumbnail_status)` — queue worker / retry scanner.

**Application-level invariants**:
- Duplicate `original_filename` within the same `folder_id` is allowed (FR-013). The on-disk filename (`stored_filename`) is unique because it is `<id>.<ext>`, so there is no collision risk.
- Deleting an `Image` cascades: the original file, the thumbnail file, and any `image_list_items` rows referencing the image are removed (FR-012, FR-025) — implemented in an Eloquent `deleting` observer.

**State transitions** (`thumbnail_status`):
```text
pending ── thumbnail job succeeds ──▶ ready
pending ── thumbnail job exhausts retries ──▶ failed
failed  ── manual retry / requeue ──▶ pending
```

---

## `image_lists`

A named, user-curated collection of images independent of the folder tree.

| Field         | Type                | Constraints                       | Notes                                            |
|---------------|---------------------|-----------------------------------|--------------------------------------------------|
| `id`          | bigint unsigned PK  |                                   |                                                  |
| `name`        | string(255)         | not null, unique                  | e.g., "Holiday 2025", "Birthday party 2026"      |
| `created_at`  | timestamp           |                                   |                                                  |
| `updated_at`  | timestamp           |                                   |                                                  |

**Indexes**: `UNIQUE (name)`.

**Application-level invariants**:
- Deleting an `ImageList` removes its `image_list_items` rows (cascade) but does NOT delete the underlying `images` (FR-026).

---

## `image_list_items`

Join table between `image_lists` and `images`. Each row represents "image X is in list Y, at position N".

| Field             | Type                | Constraints                                                    | Notes                                                                |
|-------------------|---------------------|----------------------------------------------------------------|----------------------------------------------------------------------|
| `id`              | bigint unsigned PK  |                                                                |                                                                      |
| `image_list_id`   | bigint unsigned FK  | not null; references `image_lists.id` on delete cascade        |                                                                      |
| `image_id`        | bigint unsigned FK  | not null; references `images.id` on delete cascade             | Cascade implements "image deleted → removed from lists" (FR-025).    |
| `position`        | integer unsigned    | not null                                                       | Order within the list; default order is `created_at` ascending.      |
| `created_at`      | timestamp           |                                                                |                                                                      |
| `updated_at`      | timestamp           |                                                                |                                                                      |

**Indexes / constraints**:
- `UNIQUE (image_list_id, image_id)` — an image appears at most once in a given list.
- `INDEX (image_list_id, position)` — supports default ordering on list show.

---

## Filesystem layout (data-model adjacent)

Files live on the local disk; the database stores only references.

```text
storage/app/public/
├── originals/
│   └── 42.jpg            # <image-id>.<ext>, where <ext> is derived from mime_type
└── thumbnails/
    └── 42.jpg            # <image-id>.jpg, longest edge ~400 px
```

Symlink: `public/storage → storage/app/public` (via `php artisan storage:link`). The web server serves both directories directly; PHP is not in the read path.

The image-ID-based naming means rename/move folder operations are O(1) on disk — no file I/O is needed when a folder changes parent or name.
