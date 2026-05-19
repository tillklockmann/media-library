import PhotoSwipe from 'photoswipe';
import 'photoswipe/style.css';

export type LightboxSlide = {
    src: string;
    width: number;
    height: number;
    alt: string;
};

export type LightboxOptions = {
    slides: LightboxSlide[];
    startIndex: number;
    intervalMs?: number;
    onClose?: () => void;
};

export type LightboxController = {
    currentIndex(): number;
    next(): void;
    prev(): void;
    close(): void;
    playSlideshow(): void;
    pauseSlideshow(): void;
    stopSlideshow(): void;
    isPlaying(): boolean;
    onIndexChange(cb: (index: number) => void): void;
};

const DEFAULT_INTERVAL_MS = 4000;

export function createLightboxController(options: LightboxOptions): LightboxController {
    const { slides, onClose, intervalMs = DEFAULT_INTERVAL_MS } = options;
    if (!slides.length) {
        throw new Error('createLightboxController requires at least one slide');
    }

    let index = clamp(options.startIndex, 0, slides.length - 1);
    let timer: ReturnType<typeof setInterval> | null = null;
    let listener: ((index: number) => void) | null = null;

    function setIndex(next: number): void {
        const wrapped = ((next % slides.length) + slides.length) % slides.length;
        if (wrapped === index) {
            return;
        }
        index = wrapped;
        listener?.(index);
    }

    function stopTimer(): void {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }

    return {
        currentIndex: () => index,
        next: () => setIndex(index + 1),
        prev: () => setIndex(index - 1),
        close: () => {
            stopTimer();
            onClose?.();
        },
        playSlideshow: () => {
            if (timer !== null) return;
            timer = setInterval(() => setIndex(index + 1), intervalMs);
        },
        pauseSlideshow: () => stopTimer(),
        stopSlideshow: () => stopTimer(),
        isPlaying: () => timer !== null,
        onIndexChange: (cb) => {
            listener = cb;
        },
    };
}

function clamp(value: number, min: number, max: number): number {
    return Math.max(min, Math.min(max, value));
}

/**
 * Mounts a PhotoSwipe lightbox with the given slides. Arrow-key nav and
 * Escape-to-close are handled by PhotoSwipe itself; the controller above
 * carries the slideshow timer + wrap-around logic that we unit-test.
 *
 * Returns a cleanup function that closes the lightbox.
 */
export function openLightbox(options: LightboxOptions): () => void {
    const controller = createLightboxController(options);

    const pswp = new PhotoSwipe({
        dataSource: options.slides.map((s) => ({
            src: s.src,
            width: s.width,
            height: s.height,
            alt: s.alt,
        })),
        index: controller.currentIndex(),
    });

    let closedByController = false;

    pswp.on('change', () => {
        const next = pswp.currIndex;
        const delta = next - controller.currentIndex();
        if (delta === 0) return;
        for (let i = 0; i < Math.abs(delta); i++) {
            if (delta > 0) controller.next();
            else controller.prev();
        }
    });

    controller.onIndexChange((idx) => {
        if (pswp.currIndex !== idx) {
            pswp.goTo(idx);
        }
    });

    pswp.on('close', () => {
        controller.stopSlideshow();
        if (!closedByController) {
            options.onClose?.();
        }
    });

    pswp.init();

    return () => {
        closedByController = true;
        controller.stopSlideshow();
        pswp.close();
    };
}
