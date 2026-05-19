# Contract: Inertia Page Props

Each Inertia page receives a typed prop bag from its controller. The schemas below are the source of truth — a controller MUST NOT add ad-hoc fields without updating this document, and a Vue page MUST NOT read fields that are not declared here.

All thumbnail / original URLs are paths under `/storage/...` (web-server-served static files). Folder + list IDs are the integer PKs from the data model.

## `Folders/Show` (`folders.show`)

Rendered for `GET /folders/{folder}`.

```ts
type FolderShowProps = {
  folder: {
    id: number;
    name: string;
    is_root: boolean;
    breadcrumbs: Array<{ id: number; name: string }>;   // root → current, inclusive
    parent_id: number | null;
  };
  subfolders: Array<{
    id: number;
    name: string;
    image_count: number;                                 // for the folder card badge
  }>;
  images: Array<{
    id: number;
    original_filename: string;
    width: number | null;
    height: number | null;
    thumbnail_status: 'pending' | 'ready' | 'failed';
    thumbnail_url: string | null;                        // null when not ready
    original_url: string;                                // always present
  }>;
  // Folder tree for the sidebar (root + immediate children of each open node):
  folder_tree: Array<FolderTreeNode>;
  available_lists: Array<{ id: number; name: string }>;  // for the "add to list" picker
};

type FolderTreeNode = {
  id: number;
  name: string;
  parent_id: number | null;
  has_children: boolean;
  children?: FolderTreeNode[];                           // present only for expanded nodes
};
```

## `Lists/Index` (`lists.index`)

Rendered for `GET /lists`.

```ts
type ListsIndexProps = {
  lists: Array<{
    id: number;
    name: string;
    image_count: number;
    cover_thumbnail_url: string | null;                  // first image's thumb, if any
  }>;
};
```

## `Lists/Show` (`lists.show`)

Rendered for `GET /lists/{list}`.

```ts
type ListShowProps = {
  list: {
    id: number;
    name: string;
  };
  images: Array<{
    id: number;
    original_filename: string;
    folder: { id: number; name: string };                // for the "from folder X" subtitle
    width: number | null;
    height: number | null;
    thumbnail_status: 'pending' | 'ready' | 'failed';
    thumbnail_url: string | null;
    original_url: string;
    position: number;
  }>;
};
```

## Flash / error contract

All controllers use the standard Inertia `flash` shared prop:

```ts
type SharedFlash = {
  flash: {
    success?: string;
    error?: string;
  };
  errors: Record<string, string>;                        // from validation; field → first message
};
```

## PhotoSwipe item contract (front end only)

When the Vue `Lightbox` component opens a set of images (from a folder or a list), it maps each image entry to PhotoSwipe's expected slide format:

```ts
type PhotoSwipeSlide = {
  src: string;          // image.original_url
  width: number;        // image.width
  height: number;       // image.height
  alt: string;          // image.original_filename
};
```

`width` and `height` MUST be present (PhotoSwipe needs them up-front to size the slide). The controller therefore returns the dimensions in the page props; images whose dimensions are `null` (e.g., thumbnail job not yet run) are shown as a thumbnail with a "processing" overlay and are excluded from the lightbox set until ready.
