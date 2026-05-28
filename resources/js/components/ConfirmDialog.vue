<script setup lang="ts">
    import { onMounted, onUnmounted } from 'vue';

    const props = defineProps<{
        title: string;
        message: string;
        confirmLabel?: string;
        cancelLabel?: string;
        danger?: boolean;
    }>();

    const emit = defineEmits<{
        (e: 'confirm'): void;
        (e: 'cancel'): void;
    }>();

    function onKey(event: KeyboardEvent): void {
        if (event.key === 'Escape') {
            emit('cancel');
        }
    }

    onMounted(() => window.addEventListener('keydown', onKey));
    onUnmounted(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 px-4"
        role="dialog"
        aria-modal="true"
        @click.self="emit('cancel')"
    >
        <div class="w-full max-w-md rounded-lg bg-white shadow-xl">
            <div class="p-5">
                <h3 class="text-lg font-semibold text-slate-900">{{ props.title }}</h3>
                <p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ props.message }}</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <button
                    type="button"
                    class="rounded px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-100"
                    @click="emit('cancel')"
                >
                    {{ props.cancelLabel ?? 'Cancel' }}
                </button>
                <button
                    type="button"
                    class="rounded px-3 py-1.5 text-sm text-white"
                    :class="
                        props.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-indigo-600 hover:bg-indigo-700'
                    "
                    @click="emit('confirm')"
                >
                    {{ props.confirmLabel ?? 'Confirm' }}
                </button>
            </div>
        </div>
    </div>
</template>
