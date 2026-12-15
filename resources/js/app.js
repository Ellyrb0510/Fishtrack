import './processing-preview.js';
import './browser-video-preview.js';
import './public-navigation.js';
import './login.js';
import './workspace-navigation.js';

document.querySelectorAll('[data-password-toggle]').forEach((passwordToggle) => {
    const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls') ?? '');

    if (passwordToggle instanceof HTMLButtonElement && passwordInput instanceof HTMLInputElement) {
        passwordToggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            passwordToggle.toggleAttribute('data-password-visible', showPassword);
            passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        });

        passwordInput.dataset.visibilityToggle = '';
        passwordToggle.hidden = false;
    }
});

document.querySelectorAll('[data-admin-user-form]').forEach((adminUserForm) => {
    if (!(adminUserForm instanceof HTMLFormElement)) {
        return;
    }

    const passwordInput = adminUserForm.querySelector('[data-password-input]');
    const confirmationInput = adminUserForm.querySelector('[data-password-confirmation]');
    const mismatchError = adminUserForm.querySelector('[data-password-mismatch-error]');
    const submitButton = adminUserForm.querySelector('[data-admin-user-submit]');
    const submitLabel = adminUserForm.querySelector('[data-admin-user-submit-label]');

    if (!(passwordInput instanceof HTMLInputElement)
        || !(confirmationInput instanceof HTMLInputElement)
        || !(submitButton instanceof HTMLButtonElement)
        || !(submitLabel instanceof HTMLElement)) {
        return;
    }

    let submitAttempted = false;

    const updatePasswordMatch = (showError = submitAttempted) => {
        const mismatch = (passwordInput.value !== '' || confirmationInput.value !== '')
            && passwordInput.value !== confirmationInput.value;
        const shouldShowError = showError && mismatch;
        confirmationInput.setCustomValidity(shouldShowError ? 'Passwords do not match.' : '');
        confirmationInput.setAttribute('aria-invalid', shouldShowError ? 'true' : 'false');
        if (mismatchError instanceof HTMLElement) {
            mismatchError.hidden = !shouldShowError;
        }
        return !mismatch;
    };

    passwordInput.addEventListener('input', () => updatePasswordMatch());
    confirmationInput.addEventListener('input', () => updatePasswordMatch());
    adminUserForm.addEventListener('submit', (event) => {
        submitAttempted = true;
        if (!updatePasswordMatch(true) || adminUserForm.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        adminUserForm.dataset.submitting = 'true';
        submitButton.disabled = true;
        submitLabel.textContent = submitLabel.textContent === 'Create account' ? 'Creating account...' : 'Saving changes...';
    });
});

const notificationBell = document.getElementById('notification-bell');
const notificationDropdown = document.getElementById('notification-dropdown');
const notificationCount = document.getElementById('notification-count');
const notificationList = document.getElementById('notification-list');
const markAllReadButton = document.getElementById('mark-all-read');
const deleteAllNotificationsButton = document.getElementById('delete-all-notifications');
const deleteNotificationsDialog = document.getElementById('delete-notifications-dialog');
const notificationItem = document.getElementById('notification-item');
const notificationEmptyState = document.getElementById('notification-empty-state');
const notificationFeedback = document.getElementById('notification-feedback');

let notificationActionPending = false;
let unreadNotificationCount = 0;
let hasNotifications = false;
let notificationRequestVersion = 0;

const setNotificationsOpen = (open) => {
    notificationDropdown.classList.toggle('hidden', !open);
    notificationBell.setAttribute('aria-expanded', String(open));
};

const updateNotificationActions = () => {
    markAllReadButton.disabled = unreadNotificationCount === 0 || notificationActionPending;
    deleteAllNotificationsButton.disabled = !hasNotifications || notificationActionPending;
};

const updateNotificationCount = (count) => {
    unreadNotificationCount = count;
    notificationCount.textContent = count > 9 ? '9+' : String(count);
    notificationCount.classList.toggle('hidden', count === 0);
    notificationBell.setAttribute('aria-label', count > 0 ? `Notifications (${count} unread)` : 'Notifications');
    updateNotificationActions();
};

const formatNotificationTime = (dateString) => {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);

    if (minutes < 1) return 'Just now';
    if (minutes < 60) return `${minutes}m ago`;
    if (hours < 24) return `${hours}h ago`;
    if (days < 7) return `${days}d ago`;
    return date.toLocaleDateString();
};

const renderNotifications = (notifications) => {
    hasNotifications = notifications.length > 0;
    if (notifications.length === 0) {
        notificationList.replaceChildren(notificationEmptyState.content.cloneNode(true));
        return;
    }

    const rows = notifications.map((notification) => {
        const row = notificationItem.content.firstElementChild.cloneNode(true);
        const data = notification.data ?? {};
        const sessionId = String(data.session_id ?? '');

        if (/^[1-9][0-9]*$/.test(sessionId)) {
            row.href = notificationDropdown.dataset.sessionUrl.replace('SESSION_ID', sessionId);
        }

        row.querySelector('[data-notification-title]').textContent = data.title ?? 'Notification';
        row.querySelector('[data-notification-message]').textContent = data.message ?? '';
        row.querySelector('[data-notification-time]').textContent = formatNotificationTime(notification.created_at);
        row.querySelector('[data-notification-unread]').classList.toggle('hidden', Boolean(notification.read_at));
        row.classList.toggle('bg-lagoon-50/50', !notification.read_at);

        if (data.type === 'error') {
            const icon = row.querySelector('[data-notification-icon]');
            icon.classList.remove('bg-emerald-50', 'text-emerald-600');
            icon.classList.add('bg-red-50', 'text-red-600');
            row.querySelector('[data-notification-success]').classList.add('hidden');
            row.querySelector('[data-notification-error]').classList.remove('hidden');
        }

        return row;
    });
    notificationList.replaceChildren(...rows);
};

const setNotificationFeedback = (message) => {
    notificationFeedback.textContent = message;
    notificationFeedback.classList.toggle('hidden', message === '');
};

const fetchNotifications = async () => {
    const requestVersion = ++notificationRequestVersion;
    try {
        const response = await fetch(notificationDropdown.dataset.indexUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
            signal: AbortSignal.timeout(6000),
        });
        if (requestVersion !== notificationRequestVersion) {
            return;
        }
        if (response.status === 401 || response.status === 403) {
            notificationList.replaceChildren();
            hasNotifications = false;
            updateNotificationCount(0);
            setNotificationFeedback('Sign in again to see your notifications.');
            return;
        }
        if (!response.ok) {
            throw new Error('Notifications unavailable');
        }
        const data = await response.json();
        if (requestVersion !== notificationRequestVersion) {
            return;
        }
        renderNotifications(data.notifications);
        updateNotificationCount(data.unread_count);
        setNotificationFeedback('');
    } catch {
        if (requestVersion === notificationRequestVersion) {
            setNotificationFeedback('Could not load notifications. Please try again.');
        }
    }
};

const changeNotifications = async ({ url, method, errorMessage, onSuccess }) => {
    if (notificationActionPending) {
        return;
    }
    notificationActionPending = true;
    notificationRequestVersion++;
    updateNotificationActions();
    setNotificationFeedback('');
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            signal: AbortSignal.timeout(6000),
        });
        if (!response.ok) {
            throw new Error(errorMessage);
        }
        await onSuccess();
    } catch {
        setNotificationFeedback(errorMessage);
    } finally {
        notificationActionPending = false;
        updateNotificationActions();
    }
};

if (notificationBell && notificationDropdown && notificationCount && notificationList &&
    markAllReadButton && deleteAllNotificationsButton && deleteNotificationsDialog &&
    notificationItem && notificationEmptyState && notificationFeedback) {
    notificationBell.addEventListener('click', () => {
        const open = notificationDropdown.classList.contains('hidden');
        setNotificationsOpen(open);
        if (open && !notificationActionPending) {
            void fetchNotifications();
        }
    });
    markAllReadButton.addEventListener('click', () => {
        void changeNotifications({
            url: notificationDropdown.dataset.readUrl,
            method: 'POST',
            errorMessage: 'Could not mark notifications as read. Please try again.',
            onSuccess: fetchNotifications,
        });
    });
    deleteAllNotificationsButton.addEventListener('click', () => {
        deleteNotificationsDialog.showModal();
    });
    deleteNotificationsDialog.addEventListener('submit', (event) => {
        if (event.submitter?.value !== 'delete') {
            return;
        }
        event.preventDefault();
        deleteNotificationsDialog.close();
        notificationBell.focus();
        void changeNotifications({
            url: notificationDropdown.dataset.deleteUrl,
            method: 'DELETE',
            errorMessage: 'Could not delete notifications. Please try again.',
            onSuccess: () => {
                renderNotifications([]);
                updateNotificationCount(0);
                setNotificationFeedback('All notifications deleted.');
            },
        });
    });
    document.addEventListener('click', (event) => {
        if (!notificationDropdown.contains(event.target) && !notificationBell.contains(event.target) &&
            !deleteNotificationsDialog.contains(event.target)) {
            setNotificationsOpen(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !deleteNotificationsDialog.open && !notificationDropdown.classList.contains('hidden')) {
            setNotificationsOpen(false);
            notificationBell.focus();
        }
    });
    void fetchNotifications();
    window.setInterval(() => {
        if (!document.hidden && !notificationActionPending) {
            void fetchNotifications();
        }
    }, 30000);
}

const dashboardCharts = document.querySelector('[data-dashboard-charts]');
const dashboardMetric = dashboardCharts?.querySelector('[data-dashboard-metric]');
const dashboardChartControl = dashboardCharts?.querySelector('[data-dashboard-chart-control]');

if (dashboardMetric instanceof HTMLSelectElement && dashboardChartControl instanceof HTMLElement) {
    const chartPanels = dashboardCharts.querySelectorAll('[data-dashboard-chart]');
    const selectChart = () => {
        for (const panel of chartPanels) {
            panel.hidden = panel.dataset.dashboardChart !== dashboardMetric.value;
        }
    };

    dashboardMetric.addEventListener('change', selectChart);
    selectChart();
    dashboardChartControl.hidden = false;
}

const reportPrintButton = document.querySelector('[data-report-print]');

if (reportPrintButton instanceof HTMLButtonElement) {
    reportPrintButton.addEventListener('click', () => {
        window.print();
    });
}

const uploadForm = document.querySelector('[data-video-upload-form]');

if (uploadForm instanceof HTMLFormElement) {
    const fileInput = uploadForm.querySelector('[data-video-file]');
    const selection = uploadForm.querySelector('[data-video-selection]');
    const dropzone = uploadForm.querySelector('[data-video-dropzone]');
    const dropHint = uploadForm.querySelector('[data-video-drop-hint]');
    const selectedFilePanel = uploadForm.querySelector('[data-video-selected]');
    const actions = uploadForm.querySelector('[data-video-actions]');
    const filenameLabel = uploadForm.querySelector('[data-video-filename]');
    const filesizeLabel = uploadForm.querySelector('[data-video-filesize]');
    const durationLabel = uploadForm.querySelector('[data-video-duration]');
    const preview = uploadForm.querySelector('[data-video-preview]');
    const previewError = uploadForm.querySelector('[data-video-preview-error]');
    const removeButton = uploadForm.querySelector('[data-video-remove]');
    const serverError = uploadForm.querySelector('[data-server-error]');
    const errorMessage = uploadForm.querySelector('[data-video-error]');
    const statusMessage = uploadForm.querySelector('[data-video-status]');
    const progressWrap = uploadForm.querySelector('[data-video-progress-wrap]');
    const progressStatus = uploadForm.querySelector('[data-video-progress-status]');
    const progressBar = uploadForm.querySelector('[data-video-progress]');
    const progressLabel = uploadForm.querySelector('[data-video-progress-label]');
    const submitButton = uploadForm.querySelector('[data-video-submit]');
    const cancelButton = uploadForm.querySelector('[data-video-cancel]');
    const uploadDescription = uploadForm.querySelector('[data-video-upload-description]');
    const maxBytes = Number(uploadForm.dataset.maxBytes);
    const indexUrl = uploadForm.dataset.indexUrl;
    let selectedFile = null;
    let previewUrl = null;
    let activeUpload = null;

    if (fileInput instanceof HTMLInputElement &&
        selection instanceof HTMLElement &&
        dropzone instanceof HTMLElement &&
        dropHint instanceof HTMLElement &&
        selectedFilePanel instanceof HTMLElement &&
        actions instanceof HTMLElement &&
        filenameLabel instanceof HTMLElement &&
        filesizeLabel instanceof HTMLElement &&
        durationLabel instanceof HTMLElement &&
        preview instanceof HTMLVideoElement &&
        previewError instanceof HTMLElement &&
        removeButton instanceof HTMLButtonElement &&
        errorMessage instanceof HTMLElement &&
        statusMessage instanceof HTMLElement &&
        progressWrap instanceof HTMLElement &&
        progressStatus instanceof HTMLElement &&
        progressBar instanceof HTMLProgressElement &&
        progressLabel instanceof HTMLElement &&
        submitButton instanceof HTMLButtonElement &&
        cancelButton instanceof HTMLButtonElement &&
        uploadDescription instanceof HTMLElement) {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let resizeAnimation = null;
        let dragDepth = 0;

        const resizeSelection = (update) => {
            if (reducedMotion.matches) {
                resizeAnimation?.cancel();
                update();
                return;
            }

            const oldHeight = selection.getBoundingClientRect().height;
            resizeAnimation?.cancel();
            update();
            const newHeight = selection.getBoundingClientRect().height;

            if (oldHeight !== newHeight) {
                resizeAnimation = selection.animate([
                    { height: `${oldHeight}px`, overflow: 'clip' },
                    { height: `${newHeight}px`, overflow: 'clip' },
                ], { duration: 200, easing: 'ease-out' });
            }
        };

        const setUploading = (uploading) => {
            fileInput.disabled = uploading;
            removeButton.disabled = uploading;
            submitButton.disabled = uploading;
            submitButton.hidden = uploading;
            cancelButton.hidden = !uploading;
            uploadDescription.hidden = uploading;
            progressWrap.hidden = !uploading;
        };

        cancelButton.addEventListener('click', () => activeUpload?.abort());
        const clearError = () => {
            errorMessage.textContent = '';
            serverError?.remove();
        };

        const showError = (message, { insidePreview = false } = {}) => {
            serverError?.remove();
            if (insidePreview) {
                progressWrap.after(errorMessage);
            } else if (errorMessage.parentElement === selectedFilePanel) {
                statusMessage.before(errorMessage);
            }
            errorMessage.textContent = message;
            statusMessage.textContent = '';
        };

        const showUploadError = (message, options) => {
            const restoreFocus = document.activeElement === cancelButton;
            setUploading(false);
            showError(message, options);
            if (restoreFocus) {
                submitButton.focus({ preventScroll: true });
            }
        };

        try {
            const previousUploadMessage = sessionStorage.getItem('fishtrack.video-upload-status');

            if (previousUploadMessage) {
                statusMessage.textContent = previousUploadMessage;
                sessionStorage.removeItem('fishtrack.video-upload-status');
            }
        } catch {
        }

        const releasePreview = () => {
            if (previewUrl !== null) {
                preview.pause();
                preview.removeAttribute('src');
                preview.load();
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
        };

        preview.addEventListener('durationchange', () => {
            const duration = preview.duration;
            if (previewUrl === null || !Number.isFinite(duration) || duration < 0) {
                durationLabel.hidden = true;
                return;
            }

            const totalSeconds = Math.floor(duration);
            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor(totalSeconds / 60) % 60;
            const seconds = String(totalSeconds % 60).padStart(2, '0');
            durationLabel.textContent = hours === 0
                ? `· ${minutes}:${seconds}`
                : `· ${hours}:${String(minutes).padStart(2, '0')}:${seconds}`;
            durationLabel.hidden = false;
        });

        preview.addEventListener('error', () => {
            if (previewUrl !== null && preview.error) {
                resizeSelection(() => {
                    preview.hidden = true;
                    previewError.hidden = false;
                });
            }
        });

        const selectVideo = (files) => {
            if (activeUpload !== null || !files?.length) {
                return;
            }

            if (files.length !== 1) {
                showError('Choose one video at a time.');
                return;
            }

            const [file] = files;
            if (!/\.(mp4|mov|avi|mkv|webm)$/i.test(file.name)) {
                showError('Choose an MP4, MOV, AVI, MKV, or WebM video.');
                return;
            }
            if (file.size > maxBytes) {
                showError('This file is larger than the 2 GB upload limit.');
                return;
            }
            if (file.size === 0) {
                showError('This video file is empty. Choose a different video.');
                return;
            }

            const firstSelection = selectedFile === null;
            clearError();
            statusMessage.textContent = '';
            resizeSelection(() => {
                releasePreview();
                selectedFile = file;
                filenameLabel.textContent = file.name;
                filesizeLabel.textContent = file.size >= 1048576
                    ? `${(file.size / 1048576).toFixed(1)} MB`
                    : `${Math.ceil(file.size / 1024)} KB`;
                durationLabel.hidden = true;
                previewError.hidden = true;
                preview.hidden = false;
                previewUrl = URL.createObjectURL(file);
                preview.src = previewUrl;
                dropzone.hidden = true;
                selectedFilePanel.hidden = false;
            });

            if (firstSelection) {
                if (!reducedMotion.matches) {
                    selectedFilePanel.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 200, easing: 'ease-out' });
                    actions.animate([
                        { opacity: 0, transform: 'translateY(4px)' },
                        { opacity: 1, transform: 'translateY(0)' },
                    ], { duration: 200, easing: 'ease-out' });
                }
                submitButton.focus({ preventScroll: true });
            }
        };

        fileInput.addEventListener('change', () => {
            selectVideo(fileInput.files);
            fileInput.value = '';
        });
        removeButton.addEventListener('click', () => {
            clearError();
            statusMessage.textContent = '';
            resizeSelection(() => {
                selectedFile = null;
                releasePreview();
                selectedFilePanel.hidden = true;
                dropzone.hidden = false;
            });
            if (!reducedMotion.matches) {
                dropzone.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 200, easing: 'ease-out' });
            }
            fileInput.focus({ preventScroll: true });
        });

        const isFileDrag = (event) => event.dataTransfer?.types.includes('Files');

        selection.addEventListener('dragenter', (event) => {
            if (isFileDrag(event)) {
                event.preventDefault();
                dragDepth++;
                dropzone.toggleAttribute('data-dragging', activeUpload === null);
            }
        });
        selection.addEventListener('dragover', (event) => {
            if (isFileDrag(event)) {
                event.preventDefault();
                event.dataTransfer.dropEffect = activeUpload === null ? 'copy' : 'none';
            }
        });
        selection.addEventListener('dragleave', () => {
            dragDepth = Math.max(0, dragDepth - 1);
            if (dragDepth === 0) {
                dropzone.removeAttribute('data-dragging');
            }
        });
        selection.addEventListener('drop', (event) => {
            if (isFileDrag(event)) {
                event.preventDefault();
                dragDepth = 0;
                dropzone.removeAttribute('data-dragging');
                selectVideo(event.dataTransfer.files);
            }
        });

        // Keep the accepted file independently of the picker and drag-and-drop inputs.
        fileInput.required = false;
        dropHint.classList.remove('hidden');

        uploadForm.addEventListener('submit', (event) => {
            event.preventDefault();

            if (activeUpload !== null || submitButton.disabled) {
                return;
            }

            if (selectedFile === null) {
                showError('Choose a video file before uploading.');
                return;
            }

            const formData = new FormData(uploadForm);
            formData.set('video', selectedFile);
            const shouldFocusCancel = document.activeElement === submitButton;
            clearError();
            statusMessage.textContent = '';
            progressBar.value = 0;
            progressLabel.textContent = '0%';
            progressStatus.textContent = 'Uploading video...';
            setUploading(true);
            if (shouldFocusCancel) {
                cancelButton.focus({ preventScroll: true });
            }

            const request = new XMLHttpRequest();
            activeUpload = request;
            let inactivityTimer;
            let uploadFinished = false;
            let stalled = false;
            const armInactivityTimer = () => {
                window.clearTimeout(inactivityTimer);
                inactivityTimer = window.setTimeout(() => {
                    stalled = true;
                    request.abort();
                }, 120000);
            };
            const finishRequest = () => {
                window.clearTimeout(inactivityTimer);
                activeUpload = null;
            };
            request.open('POST', uploadForm.action);
            request.setRequestHeader('Accept', 'application/json');
            request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            request.upload.addEventListener('progress', (progressEvent) => {
                armInactivityTimer();
                if (!progressEvent.lengthComputable) {
                    progressBar.removeAttribute('value');
                    progressLabel.textContent = '';
                    return;
                }

                const percent = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                uploadFinished = progressEvent.loaded >= progressEvent.total;
                progressBar.value = percent;
                progressLabel.textContent = `${percent}%`;
            });

            request.upload.addEventListener('load', () => {
                uploadFinished = true;
                armInactivityTimer();
                progressBar.value = 100;
                progressLabel.textContent = '100%';
                progressStatus.textContent = 'Finishing upload…';
            });

            request.addEventListener('load', () => {
                finishRequest();
                let response = {};

                try {
                    response = JSON.parse(request.responseText);
                } catch {
                    response = {};
                }

                if (request.status === 201) {
                    progressBar.value = 100;
                    progressLabel.textContent = '100%';
                    try {
                        sessionStorage.setItem('fishtrack.video-upload-status', response.message ?? 'Video uploaded successfully.');
                    } catch {
                        statusMessage.textContent = response.message ?? 'Video uploaded successfully.';
                    }
                    window.location.assign(indexUrl ?? window.location.pathname);
                    return;
                }

                if (request.status === 413) {
                    showUploadError('The server rejected this upload because the file is too large.');
                    return;
                }

                const validationMessage = Object.values(response.errors ?? {})
                    .flat()
                    .find((message) => typeof message === 'string');
                showUploadError(validationMessage ?? response.message ?? 'The upload failed. Please try again.');
            });

            request.addEventListener('error', () => {
                finishRequest();
                showUploadError(uploadFinished
                    ? 'The upload response was lost. Check the video library before trying again.'
                    : 'The upload could not reach the server. Check your connection and try again.');
            });

            request.addEventListener('abort', () => {
                finishRequest();
                if (uploadFinished) {
                    showUploadError('The upload response did not arrive. Check the video library before trying again.');
                } else if (stalled) {
                    showUploadError('The upload stopped making progress. Try again when your connection is stable.');
                } else {
                    showUploadError('The upload was canceled.', { insidePreview: true });
                }
            });

            armInactivityTimer();
            request.send(formData);
        });
    }
}
const deleteVideoDialog = document.getElementById('delete-video-dialog');
const deleteVideoFile = document.getElementById('delete-video-file');

if (deleteVideoDialog && deleteVideoFile) {
    let selectedVideoForm = null;

    for (const form of document.querySelectorAll('[data-delete-video-form]')) {
        form.addEventListener('submit', (event) => {
            if (typeof deleteVideoDialog.showModal !== 'function') {
                if (!window.confirm('Permanently delete this video?')) {
                    event.preventDefault();
                }
                return;
            }

            event.preventDefault();
            selectedVideoForm = form;
            deleteVideoFile.textContent = form.dataset.videoName;
            deleteVideoDialog.showModal();
        });
    }

    deleteVideoDialog.addEventListener('submit', (event) => {
        if (event.submitter?.value !== 'delete' || !selectedVideoForm) {
            return;
        }

        event.preventDefault();
        const form = selectedVideoForm;
        selectedVideoForm = null;
        deleteVideoDialog.close();
        form.querySelector('button[type="submit"]')?.setAttribute('disabled', '');
        form.submit();
    });

    deleteVideoDialog.addEventListener('close', () => {
        if (!deleteVideoDialog.open) {
            selectedVideoForm = null;
        }
    });
}

const signoutDialog = document.querySelector('#signout-dialog');
const cancelSignout = document.querySelector('#cancel-signout');
const confirmSignout = document.querySelector('#confirm-signout');
if (typeof signoutDialog?.showModal === 'function' && cancelSignout && confirmSignout) {
    let signoutForm = null;

    document.querySelectorAll('[data-signout-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            signoutForm = form;
            document.querySelectorAll('details[data-workspace-menu]').forEach((menu) => {
                menu.open = false;
            });
            signoutDialog.showModal();
        });
    });

    cancelSignout.addEventListener('click', () => signoutDialog.close());
    confirmSignout.addEventListener('click', () => {
        confirmSignout.disabled = true;
        signoutForm?.submit();
    });
    signoutDialog.addEventListener('click', (event) => {
        if (event.target === signoutDialog) {
            signoutDialog.close();
        }
    });
    signoutDialog.addEventListener('close', () => {
        signoutForm = null;
        confirmSignout.disabled = false;
    });
}

