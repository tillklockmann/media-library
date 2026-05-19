<script setup lang="ts">
    import { onMounted, onUnmounted, ref } from 'vue';

    type ImageEntry = {
        id: number;
        original_filename: string;
        width: number | null;
        height: number | null;
        thumbnail_status: 'pending' | 'ready' | 'failed';
        thumbnail_url: string | null;
        original_url: string;
    };

    const props = defineProps<{ images: ImageEntry[] }>();
    const emit = defineEmits<{ (e: 'open', index: number): void }>();

    const localStatus = ref<Record<number, ImageEntry>>({});

    function snapshot(): void {
        const map: Record<number, ImageEntry> = {};
        for (const img of props.images) {
            map[img.id] = img;
        }
        localStatus.value = map;
    }

    let pollHandle: number | undefined;

    async function pollPending(): Promise<void> {
        const pending = Object.values(localStatus.value).filter((i) => i.thumbnail_status === 'pending');
        if (!pending.length) {
            return;
        }
        await Promise.all(
            pending.map(async (img) => {
                try {
                    const res = await fetch(`/images/${img.id}/status`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) return;
                    const json = (await res.json()) as {
                        thumbnail_status: ImageEntry['thumbnail_status'];
                        thumbnail_url: string | null;
                    };
                    if (json.thumbnail_status !== img.thumbnail_status) {
                        localStatus.value[img.id] = {
                            ...img,
                            thumbnail_status: json.thumbnail_status,
                            thumbnail_url: json.thumbnail_url,
                        };
                    }
                } catch {
                    // Network blip — keep showing pending.
                }
            }),
        );
    }

    onMounted(() => {
        snapshot();
        pollHandle = window.setInterval(pollPending, 2000);
    });

    onUnmounted(() => {
        if (pollHandle !== undefined) {
            clearInterval(pollHandle);
        }
    });
</script>

<template>
    <ul class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
        <li
            v-for="(img, idx) in images"
            :key="img.id"
            class="aspect-square bg-slate-100 border border-slate-200 rounded overflow-hidden relative cursor-pointer"
            @click="emit('open', idx)"
        >
            <img
                v-if="localStatus[img.id]?.thumbnail_url ?? img.thumbnail_url"
                :src="localStatus[img.id]?.thumbnail_url ?? img.thumbnail_url ?? undefined"
                :alt="img.original_filename"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover"
            />
            <div
                v-else-if="(localStatus[img.id]?.thumbnail_status ?? img.thumbnail_status) === 'pending'"
                class="absolute inset-0 grid place-items-center text-xs text-slate-500"
            >
                Processing…
            </div>
            <div v-else class="absolute inset-0 grid place-items-center text-xs text-rose-600">
                Thumbnail failed
            </div>
        </li>
    </ul>
</template>
