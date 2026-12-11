export function initializeLandingMotion(hero) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const videoViewport = window.matchMedia('(min-width: 64rem)');
    const connection = navigator.connection;
    const video = hero.querySelector('[data-reef-video]');
    const motionButton = hero.querySelector('[data-reef-motion]');
    const motionLabel = hero.querySelector('[data-reef-motion-label]');
    const pauseIcon = hero.querySelector('[data-reef-motion-icon="pause"]');
    const playIcon = hero.querySelector('[data-reef-motion-icon="play"]');
    const revealElements = document.querySelectorAll('[data-landing-reveal]');
    let paused = false;
    let heroBounds = hero.getBoundingClientRect();
    let painted = false;
    let videoFailed = false;
    let videoRequested = false;
    let parallaxOffset = 0;

    const motionAllowed = () => !paused && !reducedMotion.matches;

    const updateMotionControl = () => {
        if (!(motionButton instanceof HTMLButtonElement) || !(motionLabel instanceof HTMLElement)) {
            return;
        }

        const isPlaying = Boolean(video && videoRequested && !video.paused && motionAllowed() && !document.hidden);
        motionButton.setAttribute('aria-pressed', String(!isPlaying));
        motionButton.setAttribute('aria-label', isPlaying ? 'Pause background video' : 'Play background video');
        motionLabel.textContent = isPlaying ? 'Pause motion' : 'Play motion';
        pauseIcon?.toggleAttribute('hidden', !isPlaying);
        playIcon?.toggleAttribute('hidden', isPlaying);
    };

    const update = (bounds = heroBounds) => {
        heroBounds = bounds;
        const motionActive = motionAllowed() && !document.hidden && bounds.bottom > 88 && bounds.top < window.innerHeight;
        const offset = motionActive ? Math.min(44, Math.max(0, -bounds.top * 0.12)) : 0;

        if (parallaxOffset !== offset) {
            parallaxOffset = offset;
            hero.style.setProperty('--reef-offset', `${offset}px`);
        }
        if (hero.hasAttribute('data-reef-motion-active') !== motionActive) {
            hero.toggleAttribute('data-reef-motion-active', motionActive);
        }

        const limitedConnection = connection?.saveData || ['slow-2g', '2g', '3g'].includes(connection?.effectiveType);
        const shouldPlay = Boolean(video && motionActive && painted && videoViewport.matches && !limitedConnection && !videoFailed);

        if (video && !shouldPlay && (!motionAllowed() || !videoViewport.matches || limitedConnection || videoFailed)) {
            hero.removeAttribute('data-reef-video-playing');
        }
        if (!video || shouldPlay === videoRequested) {
            updateMotionControl();
            return;
        }

        videoRequested = shouldPlay;
        if (shouldPlay) {
            if (!video.getAttribute('src')) {
                video.src = video.dataset.source;
            }
            void video.play().catch((error) => {
                if (videoRequested && error.name !== 'AbortError') {
                    videoFailed = true;
                    update();
                }
            });
        } else {
            video.pause();
        }
        updateMotionControl();
    };

    const updatePreferences = () => {
        document.documentElement.toggleAttribute('data-reef-motion-paused', !motionAllowed());
        motionButton.hidden = reducedMotion.matches;

        if (!motionAllowed()) {
            revealElements.forEach((element) => element.getAnimations?.().forEach((animation) => animation.cancel()));
        }
        update(hero.getBoundingClientRect());
    };

    motionButton.addEventListener('click', () => {
        paused = !paused;
        updatePreferences();
    });
    reducedMotion.addEventListener('change', updatePreferences);
    videoViewport.addEventListener('change', () => update(hero.getBoundingClientRect()));
    connection?.addEventListener?.('change', () => update());
    document.addEventListener('visibilitychange', () => update(hero.getBoundingClientRect()));

    if (video) {
        video.muted = true;
        video.addEventListener('playing', () => {
            hero.toggleAttribute('data-reef-video-playing', videoRequested);
            updateMotionControl();
        });
        video.addEventListener('play', updateMotionControl);
        video.addEventListener('pause', updateMotionControl);
        video.addEventListener('error', () => {
            videoFailed = true;
            update();
        });

        const allowVideoAfterPaint = () => {
            window.setTimeout(() => {
                painted = true;
                update(hero.getBoundingClientRect());
            }, 250);
        };

        if (document.readyState === 'complete') {
            allowVideoAfterPaint();
        } else {
            window.addEventListener('load', allowVideoAfterPaint, { once: true });
        }
    }

    if ('IntersectionObserver' in window && 'animate' in Element.prototype) {
        const revealOnEntry = new IntersectionObserver((entries, observer) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) {
                    continue;
                }

                observer.unobserve(entry.target);
                if (motionAllowed() && !entry.target.contains(document.activeElement)) {
                    entry.target.animate(
                        [{ opacity: 0.72, transform: 'translateY(12px)' }, { opacity: 1, transform: 'translateY(0)' }],
                        { duration: 560, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
                    );
                }
            }
        }, { threshold: 0.12 });
        revealElements.forEach((element) => revealOnEntry.observe(element));
    }

    updatePreferences();

    return update;
}
