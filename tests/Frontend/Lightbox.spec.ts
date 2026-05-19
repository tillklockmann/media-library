import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createLightboxController, type LightboxSlide } from '@/lib/photoswipe';

const slides: LightboxSlide[] = [
    { src: '/a.jpg', width: 100, height: 100, alt: 'a' },
    { src: '/b.jpg', width: 100, height: 100, alt: 'b' },
    { src: '/c.jpg', width: 100, height: 100, alt: 'c' },
];

describe('lightbox controller — keyboard navigation', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });
    afterEach(() => {
        vi.useRealTimers();
    });

    it('advances to the next slide on ArrowRight', () => {
        const c = createLightboxController({ slides, startIndex: 0 });
        c.next();
        expect(c.currentIndex()).toBe(1);
    });

    it('retreats on ArrowLeft', () => {
        const c = createLightboxController({ slides, startIndex: 1 });
        c.prev();
        expect(c.currentIndex()).toBe(0);
    });

    it('wraps from the last slide to the first on next()', () => {
        const c = createLightboxController({ slides, startIndex: slides.length - 1 });
        c.next();
        expect(c.currentIndex()).toBe(0);
    });

    it('wraps from the first slide to the last on prev()', () => {
        const c = createLightboxController({ slides, startIndex: 0 });
        c.prev();
        expect(c.currentIndex()).toBe(slides.length - 1);
    });

    it('emits close() and runs the onClose callback', () => {
        const onClose = vi.fn();
        const c = createLightboxController({ slides, startIndex: 0, onClose });
        c.close();
        expect(onClose).toHaveBeenCalledOnce();
    });
});
