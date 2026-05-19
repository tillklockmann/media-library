# Contract: HTTP Routes

All routes live in `routes/web.php`. The application uses Inertia.js, so most routes return either an Inertia page (`GET`) or a redirect after a mutation (`POST` / `PATCH` / `DELETE`). A small set of routes returns JSON, used by the front end for polling thumbnail readiness.

CSRF protection is enabled for every state-changing route via Laravel's default `web` middleware.

| Method | URI                                            | Name                          | Controller / Action                              | Returns       | Maps to FR     |
|--------|------------------------------------------------|-------------------------------|--------------------------------------------------|---------------|----------------|
| GET    | `/`                                            | `home`                        | `FolderController@root`                          | redirect      | —              |
| GET    | `/folders/{folder}`                            | `folders.show`                | `FolderController@show`                          | Inertia page  | FR-001, FR-014, FR-015 |
| POST   | `/folders`                                     | `folders.store`               | `FolderController@store`                         | redirect      | FR-001, FR-005 |
| PATCH  | `/folders/{folder}`                            | `folders.update`              | `FolderController@update`                        | redirect      | FR-002, FR-003, FR-004, FR-005 |
| DELETE | `/folders/{folder}`                            | `folders.destroy`             | `FolderController@destroy`                       | redirect      | FR-006         |
| POST   | `/folders/{folder}/images`                     | `images.store`                | `ImageController@store`                          | redirect      | FR-007, FR-008, FR-009, FR-010, FR-013 |
| DELETE | `/images/{image}`                              | `images.destroy`              | `ImageController@destroy`                        | redirect      | FR-012, FR-025 |
| GET    | `/images/{image}/status`                       | `images.status`               | `ImageController@status`                         | **JSON**      | FR-011         |
| GET    | `/lists`                                       | `lists.index`                 | `ImageListController@index`                      | Inertia page  | FR-021         |
| POST   | `/lists`                                       | `lists.store`                 | `ImageListController@store`                      | redirect      | FR-021         |
| GET    | `/lists/{list}`                                | `lists.show`                  | `ImageListController@show`                       | Inertia page  | FR-024         |
| PATCH  | `/lists/{list}`                                | `lists.update`                | `ImageListController@update`                     | redirect      | FR-026         |
| DELETE | `/lists/{list}`                                | `lists.destroy`               | `ImageListController@destroy`                    | redirect      | FR-026         |
| POST   | `/lists/{list}/images`                         | `lists.images.store`          | `ImageListItemController@store`                  | redirect      | FR-022         |
| DELETE | `/lists/{list}/images/{image}`                 | `lists.images.destroy`        | `ImageListItemController@destroy`                | redirect      | FR-023         |

## Validation contracts (Form Requests)

### `StoreFolderRequest` / `UpdateFolderRequest`

| Field        | Rules                                                              |
|--------------|--------------------------------------------------------------------|
| `parent_id`  | `required` (store) / `sometimes` (update), `integer`, `exists:folders,id`. On update, MUST NOT be the folder itself or any of its descendants. |
| `name`       | `required`, `string`, `max:255`, no slashes, unique within sibling set (`Rule::unique('folders')->where('parent_id', $parentId)->ignore($id)`). |

### `UploadImagesRequest`

| Field          | Rules                                                                 |
|----------------|-----------------------------------------------------------------------|
| `images`       | `required`, `array`, `min:1`.                                          |
| `images.*`     | `file`, `mimes:jpeg,png,gif,webp`, `max:25600` (25 MB in KB).         |

### `StoreImageListRequest` / `UpdateImageListRequest`

| Field   | Rules                                                                                       |
|---------|---------------------------------------------------------------------------------------------|
| `name`  | `required`, `string`, `max:255`, `unique:image_lists,name` (ignoring self on update).       |

### `StoreImageListItemRequest`

| Field       | Rules                                                                                     |
|-------------|-------------------------------------------------------------------------------------------|
| `image_id`  | `required`, `integer`, `exists:images,id`. Unique within list (DB constraint).            |

## JSON endpoint contract: `GET /images/{image}/status`

Used by the front end to poll thumbnail readiness on the folder overview.

**Response 200**:
```json
{
  "id": 42,
  "thumbnail_status": "ready",
  "thumbnail_url": "/storage/thumbnails/42.jpg"
}
```

`thumbnail_status` is one of `pending`, `ready`, `failed`. `thumbnail_url` is `null` when status is `pending` or `failed`.

## Static file contracts (served by web server)

| URL                              | File on disk                                  | Notes                              |
|----------------------------------|-----------------------------------------------|------------------------------------|
| `/storage/originals/{id}.{ext}`  | `storage/app/public/originals/{id}.{ext}`     | Served directly; no PHP in the path. |
| `/storage/thumbnails/{id}.jpg`   | `storage/app/public/thumbnails/{id}.jpg`      | Served directly; no PHP in the path. |
