<script setup lang="ts">
    import { router } from '@inertiajs/vue3';
    import { ref } from 'vue';

    const props = defineProps<{ folderId: number }>();

    const isDragging = ref(false);
    const isUploading = ref(false);
    const progress = ref(0);
    const errorMessage = ref<string | null>(null);

    function handleFiles(fileList: FileList | null): void {
        if (!fileList || !fileList.length) return;
        const files = Array.from(fileList);
        errorMessage.value = null;
        isUploading.value = true;
        progress.value = 0;

        router.post(
            `/folders/${props.folderId}/images`,
            { images: files },
            {
                forceFormData: true,
                preserveScroll: true,
                onProgress: (p) => {
                    progress.value = p?.percentage ?? 0;
                },
                onError: (errors) => {
                    errorMessage.value = Object.values(errors)[0] ?? 'Some files could not be uploaded.';
                },
                onFinish: () => {
                    isUploading.value = false;
                },
            },
        );
    }

    function onDrop(event: DragEvent): void {
        event.preventDefault();
        isDragging.value = false;
        handleFiles(event.dataTransfer?.files ?? null);
    }
</script>

<template>
    <div
        class="border-2 border-dashed rounded-lg p-6 text-center transition"
        :class="isDragging ? 'border-indigo-500 bg-indigo-50' : 'border-slate-300 bg-white'"
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop="onDrop"
    >
        <p class="text-sm text-slate-600 mb-3">Drag &amp; drop images here, or</p>
        <label
            class="inline-block px-3 py-1.5 rounded bg-slate-900 text-white text-sm cursor-pointer hover:bg-slate-700"
        >
            Choose files
            <input
                type="file"
                accept="image/jpeg,image/png,image/gif,image/webp"
                multiple
                class="hidden"
                @change="handleFiles(($event.target as HTMLInputElement).files)"
            />
        </label>
        <div v-if="isUploading" class="mt-4 text-xs text-slate-500">Uploading… {{ progress }}%</div>
        <div v-if="errorMessage" class="mt-4 text-xs text-rose-600">
            {{ errorMessage }}
        </div>
    </div>
</template>
