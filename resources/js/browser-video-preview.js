const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

for (const player of document.querySelectorAll('[data-video-player]')) {
    const video = player.querySelector('video');
    const disclosure = player.closest('details');
    const feedback = player.querySelector('[data-video-player-feedback]');
    const status = player.querySelector('[data-video-player-status]');
    let preparing = false;
    let usingBrowserPreview = false;

    const showFailure = () => {
        status.textContent = 'A browser preview could not be prepared.';
    };

    const prepare = async () => {
        try {
            const response = await fetch(video.dataset.browserPreviewUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken ?? '' },
                signal: AbortSignal.timeout(7000),
            });
            if (!response.ok) {
                showFailure();
                return;
            }

            const result = await response.json();
            if (result.status === 'ready') {
                usingBrowserPreview = true;
                status.textContent = 'Browser preview · Video only';
                video.src = result.url;
            } else if (result.status === 'preparing') {
                window.setTimeout(prepare, 2000);
            } else {
                showFailure();
            }
        } catch {
            showFailure();
        }
    };

    const handlePlaybackError = () => {
        if (!video.error || (disclosure && !disclosure.open)) {
            return;
        }
        if (usingBrowserPreview) {
            showFailure();
        } else if (!preparing) {
            preparing = true;
            feedback.hidden = false;
            status.textContent = 'Preparing a browser-compatible preview…';
            void prepare();
        }
    };

    video.addEventListener('error', handlePlaybackError);
    disclosure?.addEventListener('toggle', handlePlaybackError);
    handlePlaybackError();
}
