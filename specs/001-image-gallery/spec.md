# Feature Specification: Image Gallery Web Application

**Feature Branch**: `001-image-gallery`

**Created**: 2026-05-19

**Status**: Draft

**Input**: User description: "Build an img gallery web application. you should be able to create a folder structure. you should be able to add/upload images to individual folders. You should be able to rename folders and move them with their content. when images are added a thumbnail should be created that is used in the folder overview page. If you click on images, the original image should open in an overlay and you should be able to navigate with arrow keys to next/prev. Also a slideshow function should exist. You should be also able to create lists and add pictures to lists, like a holiday list or a birthday party list."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Organize Photos into Folders (Priority: P1)

A user wants to bring order to a collection of personal photos. They create folders (and sub-folders) to represent meaningful groupings (e.g., "2025", "2025/Trips", "2025/Trips/Iceland"), upload images into the relevant folder, and browse a folder's contents as a thumbnail grid.

**Why this priority**: Without folder creation, uploading, and a thumbnail overview, the gallery has no foundation — this is the minimum viable slice that delivers value on its own.

**Independent Test**: Create a folder, upload one or more images into it, navigate into the folder, and confirm that thumbnails appear in the overview. Delivers a usable single-folder gallery.

**Acceptance Scenarios**:

1. **Given** the gallery is empty, **When** the user creates a folder named "Holiday 2025", **Then** the folder appears in the folder list and can be opened.
2. **Given** an empty folder is open, **When** the user uploads one or more image files, **Then** each image is stored in that folder and a thumbnail is generated and shown in the overview.
3. **Given** a folder contains images, **When** the user opens the folder overview, **Then** thumbnails load and render without requiring the user to view the originals.
4. **Given** an existing folder, **When** the user creates a sub-folder inside it, **Then** the sub-folder appears nested under its parent in the folder structure.

---

### User Story 2 - View and Navigate Full-Size Images (Priority: P1)

A user browsing a folder wants to inspect images at full size, flick through them quickly with the keyboard, and run an unattended slideshow.

**Why this priority**: A gallery without a viewing experience is a file manager. Together with Story 1, this completes the core "see my photos" loop.

**Independent Test**: Open a folder with multiple images, click a thumbnail, confirm the original opens in an overlay, navigate forward and back with arrow keys, and start a slideshow that advances on its own.

**Acceptance Scenarios**:

1. **Given** a folder with multiple images is open, **When** the user clicks a thumbnail, **Then** the original-size image opens in an overlay above the folder view.
2. **Given** the image overlay is open, **When** the user presses the right arrow key, **Then** the next image in the folder is shown; pressing the left arrow shows the previous image.
3. **Given** the user is on the last image in the folder, **When** they press the right arrow, **Then** the navigation wraps to the first image (or stops at the end — see Assumptions).
4. **Given** the image overlay is open, **When** the user starts the slideshow, **Then** images advance automatically at a regular interval until the user stops it or closes the overlay.
5. **Given** the image overlay is open, **When** the user presses Escape (or activates the close control), **Then** the overlay closes and the folder overview is shown again.

---

### User Story 3 - Reorganize Folders (Priority: P2)

A user realises their folder structure is wrong (a folder is misnamed, or belongs under a different parent) and wants to rename it or move it — with all its images and sub-folders — to a new location.

**Why this priority**: Reorganisation is essential for any collection that grows beyond a handful of folders, but the gallery is usable for a while before it becomes painful.

**Independent Test**: Rename a folder and confirm its contents are still accessible under the new name. Move a folder into another folder and confirm all its images and sub-folders move with it.

**Acceptance Scenarios**:

1. **Given** a folder with images, **When** the user renames it, **Then** the folder's display name updates and all images inside remain accessible.
2. **Given** a folder with sub-folders and images, **When** the user moves it under a different parent folder, **Then** the folder and its complete contents (images and sub-folders, at any depth) appear under the new parent and no longer under the old one.
3. **Given** a folder is being renamed, **When** the user attempts to give it a name that already exists at the same level, **Then** the system rejects the rename and explains why.
4. **Given** the user attempts to move a folder into one of its own descendants, **When** they confirm the move, **Then** the system rejects the operation and explains why.

---

### User Story 4 - Curate Themed Lists (Priority: P3)

A user wants to assemble a themed collection that cuts across folders — for example, a "Best of Holiday 2025" list combining images from multiple trip folders, or a "Birthday party 2026" list — without moving the originals.

**Why this priority**: Lists are a value-add for curation and sharing-style use, but the gallery is fully functional without them.

**Independent Test**: Create a list, add images to it from at least two different folders, open the list, and confirm it shows all added images regardless of where they live in the folder structure.

**Acceptance Scenarios**:

1. **Given** the user has at least one image, **When** they create a list named "Holiday 2025", **Then** the list appears in the lists area and can be opened.
2. **Given** an open image (overlay) or selected thumbnail, **When** the user adds it to a list, **Then** the image becomes part of that list and the original stays in its folder.
3. **Given** a list contains images drawn from multiple folders, **When** the user opens the list, **Then** all added images are shown together, and clicking one opens the same overlay/navigation/slideshow experience as in a folder.
4. **Given** an image is in a list, **When** the user removes it from the list, **Then** the image disappears from the list but the original remains in its folder.
5. **Given** an image is in a list, **When** the original image is deleted from its folder, **Then** the image is also removed from any lists that referenced it.

---

### Edge Cases

- A user uploads a file that is not an image, or whose contents are corrupt: the upload is rejected with a clear message and no thumbnail is generated.
- A user uploads an image larger than the configured maximum file size: the upload is rejected with a clear message indicating the limit.
- A user uploads many images at once: the upload reports progress per file and partial success is allowed (failures do not roll back successful uploads).
- A folder is empty: the folder overview shows an empty state with a clear call to action to upload images or create sub-folders.
- Two images with the same filename are uploaded into the same folder: the second is stored alongside the first (e.g., with a disambiguated name) — uploads do not silently overwrite.
- The user presses arrow keys while the overlay is closed: the keystrokes have no gallery-specific effect.
- The user starts a slideshow on a folder/list that contains only one image: the slideshow shows that image and does not loop indefinitely without the user's awareness.
- Thumbnail generation fails for an otherwise valid upload: the original is still stored, and a placeholder thumbnail is shown until generation can be retried.
- A folder is deleted while it still contains images or sub-folders: the user must confirm, and the action removes all contained content.

## Requirements *(mandatory)*

### Functional Requirements

#### Folders

- **FR-001**: The system MUST allow the user to create folders, including nested sub-folders to an arbitrary depth.
- **FR-002**: The system MUST allow the user to rename any folder, preserving all of its contents (images and sub-folders) under the new name.
- **FR-003**: The system MUST allow the user to move any folder into a different parent folder, transferring all of its contents (images and sub-folders, at any depth) atomically.
- **FR-004**: The system MUST reject moves that would place a folder inside itself or any of its descendants, and explain the reason.
- **FR-005**: The system MUST reject creating or renaming a folder to a name that already exists at the same level, and explain the reason.
- **FR-006**: The system MUST allow the user to delete a folder; if the folder is non-empty, the user MUST confirm before the deletion proceeds.

#### Images & Uploads

- **FR-007**: The system MUST allow the user to upload one or more image files into a specific folder.
- **FR-008**: The system MUST accept common web image formats (JPEG, PNG, GIF, WebP) and reject anything else with a clear message.
- **FR-009**: The system MUST enforce a maximum per-file upload size (default: 25 MB) and reject files exceeding it with a clear message.
- **FR-010**: For every successfully uploaded image the system MUST generate a thumbnail used in the folder overview; the original is preserved unchanged.
- **FR-011**: If thumbnail generation fails, the system MUST still store the original image and display a placeholder thumbnail until generation succeeds.
- **FR-012**: The system MUST allow the user to delete an image; deletion removes it from its folder and from any lists that referenced it.
- **FR-013**: Uploading two files with the same filename into the same folder MUST NOT silently overwrite the first; both files remain accessible.

#### Folder Overview

- **FR-014**: The folder overview MUST display a thumbnail grid of the images in that folder and show contained sub-folders.
- **FR-015**: The folder overview MUST show an empty state with a call to action when the folder contains no images and no sub-folders.

#### Image Viewer

- **FR-016**: Clicking a thumbnail MUST open the original-size image in an overlay above the current view.
- **FR-017**: While the overlay is open, the Right Arrow key MUST advance to the next image and the Left Arrow key MUST return to the previous image, using the current folder or list as the navigation set.
- **FR-018**: While the overlay is open, the Escape key (and an on-screen close control) MUST close the overlay and return to the underlying view.
- **FR-019**: The system MUST provide a slideshow mode that, once started, automatically advances through the navigation set at a regular interval until the user stops it or closes the overlay.
- **FR-020**: The slideshow MUST be pause-, resume-, and stop-able from the overlay UI.

#### Lists

- **FR-021**: The system MUST allow the user to create named lists (e.g., "Holiday 2025", "Birthday party").
- **FR-022**: The system MUST allow the user to add an image to one or more lists without moving or copying the original out of its folder.
- **FR-023**: The system MUST allow the user to remove an image from a list without affecting the original image.
- **FR-024**: Opening a list MUST show its images (in user-controlled order, default: order added) and support the same overlay, arrow-key navigation, and slideshow as a folder.
- **FR-025**: If an image is deleted from its folder, the system MUST also remove it from any lists that referenced it.
- **FR-026**: The system MUST allow the user to rename and delete lists; deleting a list does NOT delete the underlying images.

### Key Entities *(include if feature involves data)*

- **Folder**: A named container for images and sub-folders. Belongs to exactly one parent folder (except the root). Has a unique name within its parent.
- **Image**: An uploaded original image plus a generated thumbnail. Belongs to exactly one folder. May appear in zero or more lists.
- **List**: A named, user-curated collection of references to images. Independent of the folder hierarchy. Removing an image from a list does not delete the underlying image; deleting an image removes it from all lists.
- **Thumbnail**: A derived, smaller representation of an Image used in overview displays. Generated automatically from the original.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A user can take a fresh, empty gallery and produce a folder containing five uploaded images with thumbnails visible in the overview in under 3 minutes.
- **SC-002**: Folder overviews containing up to 500 images display all thumbnails within 3 seconds on a typical broadband connection.
- **SC-003**: Opening an original image in the overlay from a clicked thumbnail completes in under 1 second for images up to 10 MB on a typical broadband connection.
- **SC-004**: Keyboard navigation between adjacent images in the overlay advances within 200 ms of the key press for at least 95% of navigations.
- **SC-005**: Renaming or moving a folder containing up to 1,000 images completes from the user's perspective in under 5 seconds.
- **SC-006**: A user who has never used the system before can, with no documentation, create a list and add images from two different folders to it in under 2 minutes.
- **SC-007**: At least 95% of valid image uploads (supported format, within the size limit) succeed and produce a usable thumbnail on the first attempt.

## Assumptions

- **Single-user, personal use**: The application is built for a single user (no multi-user accounts, sharing, or per-user permissions in this version). If multi-user support is later required, it will be a follow-up feature.
- **Folder nesting depth**: Folders may be nested to arbitrary depth; no hard depth limit is enforced beyond reasonable performance considerations.
- **Supported image formats**: JPEG, PNG, GIF, and WebP. Raw camera formats, HEIC, and video are out of scope for this version.
- **Maximum upload size**: 25 MB per file by default; can be adjusted via configuration but is enforced at upload time.
- **Slideshow interval**: A sensible default interval (e.g., 4 seconds per image) is used; the user may adjust it from the slideshow UI.
- **Navigation wrap-around**: In the image overlay, arrow-key navigation wraps from the last image to the first (and vice versa). The slideshow continues to advance to the first image after the last.
- **Storage**: Image originals and generated thumbnails are persisted on the server / local environment running the application. Cloud storage backends are not required for v1 but are not precluded by this specification.
- **Authentication**: No authentication is required in v1 because the application is single-user. Network exposure controls (e.g., local-only binding, reverse-proxy auth) are deployment concerns, not specification concerns.
- **Thumbnail dimensions**: Thumbnails are generated at a fixed maximum size (e.g., longest edge 400 px) suitable for grid display, preserving aspect ratio.
- **Browser support**: Latest two versions of modern evergreen desktop browsers. Mobile / touch optimisation is a nice-to-have but not required for v1.
