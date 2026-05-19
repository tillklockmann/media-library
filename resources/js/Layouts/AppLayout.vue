<script setup lang="ts">
    import { Link, usePage } from '@inertiajs/vue3';
    import { computed } from 'vue';
    import FolderTree from '@/components/FolderTree.vue';

    type FolderNode = {
        id: number;
        name: string;
        parent_id: number | null;
        is_root: boolean;
    };

    const page = usePage<{
        folder_tree: FolderNode[];
        flash: { success?: string; error?: string };
    }>();

    const flash = computed(() => page.props.flash ?? {});
    const tree = computed(() => page.props.folder_tree ?? []);
</script>

<template>
    <div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
                <Link href="/" class="font-semibold text-lg">TKM Gallery</Link>
                <nav class="flex gap-4 text-sm">
                    <Link href="/" class="hover:underline">Folders</Link>
                    <Link href="/lists" class="hover:underline">Lists</Link>
                </nav>
            </div>
        </header>

        <div v-if="flash.success" class="bg-emerald-100 text-emerald-900 px-4 py-2 text-sm text-center">
            {{ flash.success }}
        </div>
        <div v-if="flash.error" class="bg-rose-100 text-rose-900 px-4 py-2 text-sm text-center">
            {{ flash.error }}
        </div>

        <div class="flex-1 max-w-7xl w-full mx-auto px-4 py-6 flex gap-6">
            <aside class="w-64 shrink-0">
                <FolderTree :nodes="tree" />
            </aside>

            <main class="flex-1 min-w-0">
                <slot />
            </main>
        </div>
    </div>
</template>
