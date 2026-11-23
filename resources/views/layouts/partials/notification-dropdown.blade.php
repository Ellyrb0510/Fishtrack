@php($sessionRoute = request()->user()?->isAdministrator() ? 'admin.monitoring.show' : 'monitoring-sessions.show')

<div id="notification-dropdown"
    data-index-url="{{ route('notifications.index') }}"
    data-read-url="{{ route('notifications.read-all') }}"
    data-delete-url="{{ route('notifications.destroy') }}"
    data-session-url="{{ route($sessionRoute, ['monitoringSession' => 'SESSION_ID', 'tab' => 'analysis']) }}"
    class="absolute right-0 top-full z-50 mt-3 hidden w-96 max-w-[calc(100vw_-_2rem)] rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10">
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b border-slate-100 px-4 py-2">
        <h3 class="text-sm font-semibold text-slate-900">Notifications</h3>
        <div class="flex flex-wrap items-center gap-1">
            <button type="button" id="mark-all-read" disabled class="min-h-9 rounded-lg px-2 text-xs font-semibold text-lagoon-700 enabled:hover:bg-lagoon-50 disabled:text-slate-400">Mark all read</button>
            <button type="button" id="delete-all-notifications" disabled class="min-h-9 rounded-lg px-2 text-xs font-semibold text-rose-700 enabled:hover:bg-rose-50 disabled:text-slate-400">Delete all</button>
        </div>
    </div>
    <div id="notification-list" class="max-h-80 overflow-y-auto"></div>
    <template id="notification-empty-state">
        <div class="px-4 py-8 text-center">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-slate-50 text-slate-400 mx-auto">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                    <path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10Z" stroke="currentColor" stroke-width="1.7" />
                    <path d="M8 12h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                </svg>
            </span>
            <p class="mt-3 text-sm font-semibold text-slate-800">No notifications</p>
            <p class="mt-1 text-xs text-slate-500">You're all caught up!</p>
        </div>
    </template>
    <template id="notification-item">
        <a class="flex gap-3 px-4 py-3 transition-colors hover:bg-slate-50">
            <span data-notification-icon class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg data-notification-success viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.7" />
                    <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <svg data-notification-error viewBox="0 0 24 24" class="hidden h-5 w-5" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.7" />
                    <path d="M12 8v4m0 4h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <p data-notification-title class="wrap-break-word text-sm font-medium text-slate-900"></p>
                <p data-notification-message class="mt-0.5 wrap-break-word text-xs text-slate-600"></p>
                <p data-notification-time class="mt-1 text-[10px] text-slate-500"></p>
            </div>
            <span data-notification-unread class="hidden h-2 w-2 shrink-0 rounded-full bg-lagoon-600" aria-label="Unread"></span>
        </a>
    </template>
    <p id="notification-feedback" role="status" class="hidden border-t border-slate-100 px-4 py-3 text-xs text-slate-600"></p>
</div>

<dialog id="delete-notifications-dialog" class="fixed inset-0 m-auto w-11/12 max-w-sm rounded-3xl bg-white shadow-2xl shadow-slate-950/20 backdrop:bg-slate-950/40 backdrop:backdrop-blur-sm" aria-labelledby="delete-notifications-title" aria-describedby="delete-notifications-description">
    <form method="dialog" class="flex flex-col gap-5 p-6">
        <div class="flex flex-col gap-2">
            <h2 id="delete-notifications-title" class="text-lg font-semibold text-slate-900">Delete all notifications?</h2>
            <p id="delete-notifications-description" class="text-sm leading-6 text-slate-600">This permanently clears all read and unread notifications from your account.</p>
        </div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="submit" value="cancel" autofocus class="min-h-11 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
            <button type="submit" value="delete" class="min-h-11 rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Delete all</button>
        </div>
    </form>
</dialog>
