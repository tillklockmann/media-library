import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createLightboxController, type LightboxSlide } from '@/lib/photoswipe';

const slides: LightboxSlide[] = [
    { src: '/a.jpg', width: 100, height: 100, alt: 'a' },
    { src: '/b.jpg', width: 100, height: 100, alt: 'b' },
    { src: '/c.jpg', width: 100, height: 100, alt: 'c' },
];

describe('lightbox controller — slideshow', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });
    afterEach(() => {
        vi.useRealTimers();
    });

    it('advances at the configured interval once playing', () => {
        const c = createLightboxController({ slides, startIndex: 0, intervalMs: 1000 });
        c.playSlideshow();

        vi.advanceTimersByTime(1000);
        expect(c.currentIndex()).toBe(1);

        vi.advanceTimersByTime(1000);
        expect(c.currentIndex()).toBe(2);
    });

    it('pause stops the timer; resume continues from where it stopped', () => {
        const c = createLightboxController({ slides, startIndex: 0, intervalMs: 1000 });
        c.playSlideshow();
        vi.advanceTimersByTime(1000);
        expect(c.currentIndex()).toBe(1);

        c.pauseSlideshow();
        vi.advanceTimersByTime(5000);
        expect(c.currentIndex()).toBe(1);

        c.playSlideshow();
        vi.advanceTimersByTime(1000);
        expect(c.currentIndex()).toBe(2);
    });

    it('stop halts the slideshow and clears any pending tick', () => {
        const c = createLightboxController({ slides, startIndex: 0, intervalMs: 1000 });
        c.playSlideshow();
        vi.advanceTimersByTime(500);
        c.stopSlideshow();

        vi.advanceTimersByTime(5000);
        expect(c.currentIndex()).toBe(0);
        expect(c.isPlaying()).toBe(false);
    });
});
