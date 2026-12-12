const desktopQuery = '(min-width: 64rem)';
const motionQuery = '(prefers-reduced-motion: reduce)';

export function initializeLandingMotion(hero) {
    const desktop = window.matchMedia(desktopQuery);
    const reducedMotion = window.matchMedia(motionQuery);
    const connection = navigator.connection;
    const video = hero.querySelector('[data-reef-video]');
    const sources = hero.querySelector('[data-reef-sources]');
    const motionButton = hero.querySelector('[data-reef-motion]');
    const motionLabel = hero.querySelector('[data-reef-motion-label]');
    const pauseIcon = hero.querySelector('[data-reef-motion-icon="pause"]');
    const playIcon = hero.querySelector('[data-reef-motion-icon="play"]');
    let heroVisible = false;
    let posterPainted = false;
    let userPaused = false;
    let playBlocked = false;
    let playbackPending = false;
    let videoFailed = false;
    let videoStarted = false;

    const motionAllowed = () => desktop.matches && !reducedMotion.matches;
    const canPlayVideo = () => motionAllowed() && !videoFailed && !connection?.saveData &&
        !['slow-2g', '2g', '3g'].includes(connection?.effectiveType);

    const updateControl = () => {
        motionButton.hidden = !canPlayVideo() || (!videoStarted && !playBlocked);
        motionButton.setAttribute('aria-label', video.paused ? 'Play background video' : 'Pause background video');
        motionLabel.textContent = video.paused ? 'Play video' : 'Pause video';
        pauseIcon.hidden = video.paused;
        playIcon.hidden = !video.paused;
    };

    const showPoster = () => {
        videoFailed = true;
        hero.removeAttribute('data-reef-video-playing');
        updateControl();
    };

    const syncPlayback = () => {
        const playable = canPlayVideo();
        if (!playable) {
            hero.removeAttribute('data-reef-video-playing');
        }
        if (!playable || !posterPainted || !heroVisible || document.hidden || userPaused || playBlocked) {
            video.pause();
            updateControl();
            return;
        }
        if (playbackPending || !video.paused) {
            return;
        }

        if (!video.firstElementChild) {
            const videoSources = sources.content.cloneNode(true);
            videoSources.lastElementChild.addEventListener('error', showPoster, { once: true });
            video.append(videoSources);
        }

        playbackPending = true;
        void video.play().catch((error) => {
            if (error.name === 'NotAllowedError') {
                playBlocked = true;
            } else if (error.name !== 'AbortError') {
                showPoster();
            }
        }).finally(() => {
            playbackPending = false;
            syncPlayback();
        });
    };

    video.addEventListener('playing', () => {
        videoStarted = true;
        hero.toggleAttribute('data-reef-video-playing', canPlayVideo());
        updateControl();
    });
    video.addEventListener('play', updateControl);
    video.addEventListener('pause', updateControl);
    video.addEventListener('error', showPoster);
    motionButton.addEventListener('click', () => {
        userPaused = !video.paused;
        playBlocked = false;
        syncPlayback();
    });
    document.addEventListener('visibilitychange', syncPlayback);
    window.addEventListener('pageshow', syncPlayback);
    connection?.addEventListener?.('change', syncPlayback);

    if ('IntersectionObserver' in window) {
        const heroObserver = new IntersectionObserver(([entry]) => {
            heroVisible = entry.isIntersecting;
            syncPlayback();
        }, { rootMargin: '-72px 0px 0px' });
        heroObserver.observe(hero);
    } else {
        heroVisible = true;
    }

    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            posterPainted = true;
            syncPlayback();
        });
    });

    const revealElements = document.querySelectorAll('[data-landing-reveal]');
    if ('IntersectionObserver' in window && 'animate' in Element.prototype) {
        const revealOnEntry = new IntersectionObserver((entries, observer) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) {
                    continue;
                }
                observer.unobserve(entry.target);
                if (motionAllowed() && !entry.target.contains(document.activeElement)) {
                    entry.target.animate(
                        [{ opacity: 0.82, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }],
                        { duration: 520, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
                    );
                }
            }
        }, { threshold: 0.14 });
        revealElements.forEach((element) => revealOnEntry.observe(element));
    }

    const updatePreferences = () => {
        if (!motionAllowed()) {
            for (const element of revealElements) {
                element.getAnimations?.().forEach((animation) => animation.cancel());
            }
        }
        syncPlayback();
    };
    desktop.addEventListener('change', updatePreferences);
    reducedMotion.addEventListener('change', updatePreferences);
}
