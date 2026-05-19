<script setup lang="ts">
    import { onMounted, onUnmounted } from 'vue';
    import { openLightbox } from '@/lib/photoswipe';

    type ImageEntry = {
        id: number;
        original_filename: string;
        width: number | null;
        height: number | null;
        thumbnail_status: 'pending' | 'ready' | 'failed';
        thumbnail_url: string | null;
        original_url: string;
    };

    const props = defineProps<{ images: ImageEntry[]; startIndex: number }>();
    const emit = defineEmits<{ (e: 'close'): void }>();

    let cleanup: (() => void) | undefined;

    onMounted(() => {
        const slides = props.images
            .filter((i) => i.thumbnail_status === 'ready' && i.width && i.height)
            .map((i) => ({
                src: i.original_url,
                width: i.width as number,
                height: i.height as number,
                alt: i.original_filename,
            }));

        if (!slides.length) {
            emit('close');
            return;
        }

        cleanup = openLightbox({
            slides,
            startIndex: Math.min(props.startIndex, slides.length - 1),
            onClose: () => emit('close'),
        });
    });

    onUnmounted(() => {
        cleanup?.();
    });
</script>

<template>
    <div />
</template>
