const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
const previewWaitMs = 120000;

for (const player of document.querySelectorAll('[data-video-player]')) {
    const video = player.querySelector('video');
    const disclosure = player.closest('details');
    const feedback = player.querySelector('[data-video-player-feedback]');
    const status = player.querySelector('[data-video-player-status]');
    const retryButton = player.querySelector('[data-video-player-retry]');
    let preparing = false;
    let usingBrowserPreview = false;
    let requestVersion = 0;
    let retryTimer = null;
    let deadline = 0;

    const showFailure = (message = 'A browser preview could not be prepared.') => {
        preparing = false;
        status.textContent = message;
        retryButton.hidden = false;
    };

    const prepare = async (version) => {
        if (version !== requestVersion) {
            return;
        }
        if (performance.now() >= deadline) {
            showFailure('The browser preview is taking longer than expected.');
            return;
        }

        try {
            const response = await fetch(video.dataset.browserPreviewUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken ?? '' },
                signal: AbortSignal.timeout(7000),
            });
            if (version !== requestVersion) {
                return;
            }
            if (!response.ok) {
                showFailure();
                return;
            }

            const result = await response.json();
            if (version !== requestVersion) {
                return;
            }
            if (result.status === 'ready') {
                preparing = false;
                usingBrowserPreview = true;
                status.textContent = 'Browser preview · Video only';
                video.src = result.url;
            } else if (result.status === 'preparing' || result.status === 'busy') {
                status.textContent = result.status === 'busy'
                    ? 'Waiting for the browser preview service.'
                    : 'Preparing a browser-compatible preview…';
                const waitMs = (result.retry_after_seconds ?? 2) * 1000;
                retryTimer = window.setTimeout(() => prepare(version), Math.min(waitMs, Math.max(0, deadline - performance.now())));
            } else {
                showFailure();
            }
        } catch {
            if (version === requestVersion) {
                showFailure();
            }
        }
    };

    const startPreparation = () => {
        preparing = true;
        retryButton.hidden = true;
        feedback.hidden = false;
        status.textContent = 'Preparing a browser-compatible preview…';
        deadline = performance.now() + previewWaitMs;
        void prepare(++requestVersion);
    };

    const handlePlaybackError = () => {
        if (!video.error || (disclosure && !disclosure.open)) {
            return;
        }
        if (usingBrowserPreview) {
            showFailure();
        } else if (!preparing) {
            startPreparation();
        }
    };

    video.addEventListener('error', handlePlaybackError);
    retryButton.addEventListener('click', () => {
        usingBrowserPreview = false;
        startPreparation();
    });
    disclosure?.addEventListener('toggle', () => {
        if (!disclosure.open && preparing) {
            window.clearTimeout(retryTimer);
            requestVersion++;
            preparing = false;
            return;
        }
        handlePlaybackError();
    });
    handlePlaybackError();
}
