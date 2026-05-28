<script setup lang="ts">
    import { Link, router, usePage } from '@inertiajs/vue3';
    import { computed, ref } from 'vue';
    import AppLayout from '@/Layouts/AppLayout.vue';
    import ThumbnailGrid from '@/components/ThumbnailGrid.vue';
    import UploadDropzone from '@/components/UploadDropzone.vue';
    import Lightbox from '@/components/Lightbox.vue';
    import ConfirmDialog from '@/components/ConfirmDialog.vue';

    type ImageEntry = {
        id: number;
        original_filename: string;
        width: number | null;
        height: number | null;
        thumbnail_status: 'pending' | 'ready' | 'failed';
        thumbnail_url: string | null;
        original_url: string;
    };

    type Subfolder = { id: number; name: string; image_count: number };
    type FolderNode = { id: number; name: string; parent_id: number | null; is_root: boolean };

    const props = defineProps<{
        folder: {
            id: number;
            name: string;
            is_root: boolean;
            parent_id: number | null;
            breadcrumbs: Array<{ id: number; name: string }>;
        };
        subfolders: Subfolder[];
        images: ImageEntry[];
    }>();

    const page = usePage();
    const folderTree = computed<FolderNode[]>(() => (page.props.folder_tree as FolderNode[]) ?? []);

    const newFolderName = ref('');
    const showNewFolderInput = ref(false);
    const lightboxOpenIndex = ref<number | null>(null);

    const renameValue = ref('');
    const showRenameInput = ref(false);
    const showMovePicker = ref(false);
    const showDeleteConfirm = ref(false);

    function submitNewFolder(): void {
        if (!newFolderName.value.trim()) {
            return;
        }
        router.post(
            '/folders',
            { parent_id: props.folder.id, name: newFolderName.value.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    newFolderName.value = '';
                    showNewFolderInput.value = false;
                },
            },
        );
    }

    function openRename(): void {
        renameValue.value = props.folder.name;
        showRenameInput.value = true;
    }

    function submitRename(): void {
        if (!renameValue.value.trim() || renameValue.value === props.folder.name) {
            showRenameInput.value = false;
            return;
        }
        router.patch(
            `/folders/${props.folder.id}`,
            { name: renameValue.value.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    showRenameInput.value = false;
                },
            },
        );
    }

    const descendantIds = computed<Set<number>>(() => {
        const ids = new Set<number>([props.folder.id]);
        const childrenOf = new Map<number, number[]>();
        folderTree.value.forEach((n) => {
            if (n.parent_id !== null) {
                if (!childrenOf.has(n.parent_id)) {
                    childrenOf.set(n.parent_id, []);
                }
                childrenOf.get(n.parent_id)!.push(n.id);
            }
        });
        const stack = [props.folder.id];
        while (stack.length) {
            const cur = stack.pop()!;
            (childrenOf.get(cur) ?? []).forEach((id) => {
                if (!ids.has(id)) {
                    ids.add(id);
                    stack.push(id);
                }
            });
        }
        return ids;
    });

    const moveCandidates = computed<FolderNode[]>(() =>
        folderTree.value.filter((n) => !descendantIds.value.has(n.id) && n.id !== props.folder.parent_id),
    );

    function moveTo(targetId: number): void {
        router.patch(
            `/folders/${props.folder.id}`,
            { parent_id: targetId },
            {
                preserveScroll: true,
                onSuccess: () => {
                    showMovePicker.value = false;
                },
            },
        );
    }

    function confirmDelete(): void {
        router.delete(`/folders/${props.folder.id}`, {
            data: { confirm: true },
            onSuccess: () => {
                showDeleteConfirm.value = false;
            },
        });
    }

    function openLightbox(index: number): void {
        lightboxOpenIndex.value = index;
    }

    function closeLightbox(): void {
        lightboxOpenIndex.value = null;
    }
</script>

<template>
    <AppLayout>
        <nav class="text-sm text-slate-600 mb-4">
            <span v-for="(crumb, i) in folder.breadcrumbs" :key="crumb.id">
                <Link
                    :href="crumb.id === folder.breadcrumbs[0]?.id ? '/' : `/folders/${crumb.id}`"
                    class="hover:underline"
                    >{{ crumb.name }}</Link
                >
                <span v-if="i < folder.breadcrumbs.length - 1" class="mx-1">/</span>
            </span>
        </nav>

        <header class="flex items-center justify-between mb-6 gap-2 flex-wrap">
            <h1 class="text-2xl font-semibold">{{ folder.is_root ? 'All folders' : folder.name }}</h1>
            <div class="flex gap-2 flex-wrap">
                <button
                    type="button"
                    class="px-3 py-1.5 rounded bg-indigo-600 text-white text-sm hover:bg-indigo-700"
                    @click="showNewFolderInput = !showNewFolderInput"
                >
                    New folder
                </button>
                <template v-if="!folder.is_root">
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded border border-slate-300 text-sm hover:bg-white"
                        @click="openRename"
                    >
                        Rename
                    </button>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded border border-slate-300 text-sm hover:bg-white"
                        @click="showMovePicker = true"
                    >
                        Move
                    </button>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded border border-red-300 text-red-700 text-sm hover:bg-red-50"
                        @click="showDeleteConfirm = true"
                    >
                        Delete
                    </button>
                </template>
            </div>
        </header>

        <form v-if="showNewFolderInput" class="mb-6 flex gap-2" @submit.prevent="submitNewFolder">
            <input
                v-model="newFolderName"
                type="text"
                placeholder="Folder name"
                class="border border-slate-300 rounded px-3 py-1.5 text-sm flex-1"
                autofocus
            />
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white text-sm">Create</button>
        </form>

        <form v-if="showRenameInput" class="mb-6 flex gap-2" @submit.prevent="submitRename">
            <input
                v-model="renameValue"
                type="text"
                placeholder="New folder name"
                class="border border-slate-300 rounded px-3 py-1.5 text-sm flex-1"
                autofocus
            />
            <button type="submit" class="px-3 py-1.5 rounded bg-slate-900 text-white text-sm">Rename</button>
            <button
                type="button"
                class="px-3 py-1.5 rounded text-slate-600 text-sm"
                @click="showRenameInput = false"
            >
                Cancel
            </button>
        </form>

        <div
            v-if="showMovePicker"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 px-4"
            role="dialog"
            aria-modal="true"
            @click.self="showMovePicker = false"
        >
            <div class="w-full max-w-md rounded-lg bg-white shadow-xl">
                <div class="p-5">
                    <h3 class="text-lg font-semibold text-slate-900">Move folder</h3>
                    <p class="mt-1 text-sm text-slate-600">Select a new parent for "{{ folder.name }}".</p>
                </div>
                <ul class="max-h-64 overflow-y-auto border-t border-slate-200">
                    <li v-if="moveCandidates.length === 0" class="px-5 py-3 text-sm text-slate-500">
                        No valid destinations.
                    </li>
                    <li v-for="cand in moveCandidates" :key="cand.id">
                        <button
                            type="button"
                            class="w-full px-5 py-2 text-left text-sm hover:bg-slate-100"
                            @click="moveTo(cand.id)"
                        >
                            {{ cand.is_root ? '/' : cand.name }}
                        </button>
                    </li>
                </ul>
                <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                    <button
                        type="button"
                        class="rounded px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-100"
                        @click="showMovePicker = false"
                    >
                        Cancel
                    </button>
                </div>
            </div>
        </div>

        <ConfirmDialog
            v-if="showDeleteConfirm"
            title="Delete folder?"
            :message="`This will permanently delete '${folder.name}' along with every image and sub-folder it contains. This action cannot be undone.`"
            confirm-label="Delete folder"
            danger
            @confirm="confirmDelete"
            @cancel="showDeleteConfirm = false"
        />

        <section v-if="subfolders.length" class="mb-8">
            <h2 class="text-sm uppercase tracking-wide text-slate-500 mb-3">Sub-folders</h2>
            <ul class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <li v-for="sf in subfolders" :key="sf.id">
                    <Link
                        :href="`/folders/${sf.id}`"
                        class="block border border-slate-200 rounded p-3 hover:bg-white hover:shadow-sm"
                    >
                        <div class="font-medium truncate">{{ sf.name }}</div>
                        <div class="text-xs text-slate-500 mt-1">{{ sf.image_count }} images</div>
                    </Link>
                </li>
            </ul>
        </section>

        <section class="mb-8">
            <UploadDropzone :folder-id="folder.id" />
        </section>

        <section v-if="images.length">
            <h2 class="text-sm uppercase tracking-wide text-slate-500 mb-3">Images</h2>
            <ThumbnailGrid :images="images" @open="openLightbox" />
        </section>

        <p v-else-if="!subfolders.length" class="text-slate-500 text-sm">
            This folder is empty. Upload images or create a sub-folder to get started.
        </p>

        <Lightbox
            v-if="lightboxOpenIndex !== null"
            :images="images"
            :start-index="lightboxOpenIndex"
            @close="closeLightbox"
        />
    </AppLayout>
</template>
