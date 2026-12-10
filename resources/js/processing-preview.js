const panel = document.querySelector('[data-processing-preview]');

if (panel) {
    const stageLabel = panel.querySelector('[data-preview-stage]');
    const preview = panel.querySelector('[data-preview-image]');
    const placeholder = panel.querySelector('[data-preview-placeholder]');
    const frameCount = panel.querySelector('[data-preview-frame-count]');
    const progress = panel.querySelector('[data-preview-progress]');
    const timeLabel = panel.querySelector('[data-preview-time-label]');
    const elapsed = panel.querySelector('[data-preview-time]');
    const detections = panel.querySelector('[data-preview-detections]');
    const detectionCount = panel.querySelector('[data-preview-detections-count]');
    const speciesList = panel.querySelector('[data-preview-species-list]');
    const speciesEmpty = panel.querySelector('[data-preview-species-empty]');
    const speciesRow = panel.querySelector('[data-preview-species-row]');
    const message = panel.querySelector('[data-preview-message]');
    const cancelForm = panel.querySelector('[data-preview-cancel-form]');
    const numberFormat = new Intl.NumberFormat();
    const labels = {
        queued: 'Queued',
        processing: 'Processing',
        cancelling: 'Cancelling',
        saving: 'Saving results',
    };
    let displayedFrame = null;
    let previewBlobUrl = null;
    let displayedSpecies = null;

    cancelForm?.addEventListener('submit', (event) => {
        if (!window.confirm('Cancel this analysis? You can start a new run with the original video.')) {
            event.preventDefault();
        }
    });

    function formatElapsed(seconds) {
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor(seconds / 60) % 60;
        const remainder = seconds % 60;
        const parts = [];

        if (hours > 0) {
            parts.push(hours + 'h');
        }
        if (hours > 0 || minutes > 0) {
            parts.push(minutes + 'm');
        }
        parts.push(remainder + 's');

        return parts.join(' ');
    }

    async function showPreview(url) {
        if (!url || url === displayedFrame) {
            return;
        }

        try {
            const response = await fetch(url, {
                cache: 'no-store',
                signal: AbortSignal.timeout(3000),
            });
            if (!response.ok || !response.headers.get('Content-Type')?.startsWith('image/jpeg')) {
                return;
            }

            const nextBlobUrl = URL.createObjectURL(await response.blob());
            preview.src = nextBlobUrl;
            preview.hidden = false;
            placeholder.hidden = true;
            if (previewBlobUrl) {
                URL.revokeObjectURL(previewBlobUrl);
            }
            previewBlobUrl = nextBlobUrl;
            displayedFrame = url;
        } catch {
            // Keep the last frame visible if the next one is delayed.
        }
    }

    function updateSpeciesCounts(status) {
        const counts = status.species_counts;
        const speciesKey = JSON.stringify([counts, status.frames_processed > 0]);
        if (speciesKey === displayedSpecies) {
            return;
        }
        displayedSpecies = speciesKey;
        const hasCounts = Array.isArray(counts) && counts.length > 0;
        speciesList.hidden = !hasCounts;
        speciesEmpty.hidden = hasCounts;

        if (!hasCounts) {
            speciesList.replaceChildren();
            if (Array.isArray(counts)) {
                speciesEmpty.textContent = 'No fish have been tracked yet.';
            } else {
                speciesEmpty.textContent = status.frames_processed === 0
                    ? 'Waiting for species counts.'
                    : 'Live species counts are unavailable for this run.';
            }
            return;
        }

        const rows = counts.map(({ class_label, count, track_ids }) => {
            const row = speciesRow.content.firstElementChild.cloneNode(true);
            row.querySelector('[data-preview-species-label]').textContent = class_label;
            row.querySelector('[data-preview-species-count]').textContent = numberFormat.format(count);
            const trackLabel = row.querySelector('[data-preview-track-ids]');
            trackLabel.hidden = !Array.isArray(track_ids);
            if (Array.isArray(track_ids)) {
                const heading = track_ids.length < count ? 'Sample track IDs ' : 'Track IDs ';
                trackLabel.textContent = heading + track_ids.map((id) => '#' + id).join(', ');
            }

            return row;
        });
        speciesList.replaceChildren(...rows);
    }

    function updateStatus(status) {
        const stage = status.stage;
        const label = labels[stage];

        if (stageLabel.textContent.trim() !== label) {
            stageLabel.textContent = label;
        }
        stageLabel.dataset.stage = stage;
        timeLabel.textContent = stage === 'queued' ? 'Time in queue' : 'Elapsed';
        elapsed.textContent = formatElapsed(status.elapsed_seconds);

        const processed = numberFormat.format(status.frames_processed);
        if (status.source_frame_count) {
            const total = numberFormat.format(status.source_frame_count);
            frameCount.textContent = processed + ' / ' + total + ' frames · ' + status.percent + '%';
        } else if (status.frames_processed > 0) {
            frameCount.textContent = processed + ' frames processed';
        }

        if (status.percent === null) {
            progress.removeAttribute('value');
        } else {
            progress.value = status.percent;
        }

        detections.hidden = status.frame_detections === null;
        if (!detections.hidden) {
            detectionCount.textContent = numberFormat.format(status.frame_detections);
        }
        updateSpeciesCounts(status);

        const messages = {
            queued: 'Waiting for analysis to start.',
            processing: status.frames_processed > 0
                ? 'Analyzing survey footage.'
                : 'Waiting for the first processed frame.',
            cancelling: 'Cancellation requested. Waiting for the current frame to finish.',
            saving: 'Saving detections and tracks.',
        };
        message.textContent = messages[stage];
    }

    async function poll() {
        if (document.hidden) {
            window.setTimeout(poll, 1500);
            return;
        }

        let delay = 600;
        try {
            const response = await fetch(panel.dataset.statusUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(6000),
            });
            if ([401, 403, 404].includes(response.status)) {
                placeholder.hidden = true;
                message.textContent = 'This session is no longer accessible. Reopen the session to check its status.';
                return;
            }
            if (!response.ok) {
                throw new Error('Processing status is unavailable.');
            }

            const status = await response.json();
            if (['completed', 'failed', 'cancelled'].includes(status.stage)) {
                window.location.reload();
                return;
            }
            updateStatus(status);
            await showPreview(status.preview_url);

            if (status.stage === 'queued') {
                delay = 1500;
            }
        } catch {
            message.textContent = 'Status temporarily unavailable. Trying to reconnect…';
            delay = 3000;
        }

        window.setTimeout(poll, delay);
    }

    poll();
}
