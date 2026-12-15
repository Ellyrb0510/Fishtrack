@cannot('administer')
    <nav aria-label="Primary navigation" class="flex flex-col gap-1.5">
        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">Workspace</p>

        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
                <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
                <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
                <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
            </svg>
            <span>Overview</span>
        </a>

        <a href="{{ route('videos.index') }}" @if (request()->routeIs('videos.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('videos.*') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <rect x="3" y="5" width="12.5" height="14" rx="2" stroke="currentColor" stroke-width="1.7" />
                <path d="m15.5 10 5-3v10l-5-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>Video library</span>
        </a>

        <a href="{{ route('monitoring-sessions.index') }}" @if (request()->routeIs('monitoring-sessions.*', 'processing-jobs.live')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('monitoring-sessions.*', 'processing-jobs.live') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <path d="M4 12a8 8 0 1 1 2.4 5.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                <path d="M4 5.5V12h6.5M12 8v4l2.7 1.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>Monitoring sessions</span>
        </a>

        <a href="{{ route('reports.index') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('reports.*') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <path d="M4 19.5h16M6.5 16V11m5 5V5m5 11V8m4 8v-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>Reports</span>
        </a>

        <a href="{{ route('settings.index') }}" @if (request()->routeIs('settings.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('settings.*') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z" stroke="currentColor" stroke-width="1.7" />
                <path d="m19.2 13.8 1.3 1-.9 1.6-1.6-.5a7.6 7.6 0 0 1-1.5.9l-.3 1.7h-1.9l-.4-1.6a7.6 7.6 0 0 1-1.7 0l-.9 1.4-1.7-.8.3-1.7a7.7 7.7 0 0 1-1.2-1.2l-1.7.3-.8-1.7 1.4-.9a7.6 7.6 0 0 1 0-1.7l-1.4-.9.8-1.7 1.7.3a7.7 7.7 0 0 1 1.2-1.2l-.3-1.7 1.7-.8.9 1.4a7.6 7.6 0 0 1 1.7 0l.4-1.6h1.9l.3 1.7a7.6 7.6 0 0 1 1.5.9l1.6-.5.9 1.6-1.3 1a7.6 7.6 0 0 1 0 1.7Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>Settings</span>
        </a>
    </nav>
@endcannot

@can('administer')
    <nav aria-label="Administration" class="flex flex-col gap-1.5">
        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">Administration</p>

        <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
                <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
                <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
                <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.7" />
            </svg>
            <span>Admin overview</span>
        </a>

        <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.7" />
                <path d="M3.5 19v-1.5a4.5 4.5 0 0 1 4.5-4.5h2a4.5 4.5 0 0 1 4.5 4.5V19m8 0v-1.5a4.5 4.5 0 0 0-4.5-4.5m-2-8a3 3 0 0 1 0 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
            </svg>
            <span>Manage users</span>
        </a>

        <a href="{{ route('admin.data.index') }}" @if (request()->routeIs('admin.data.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('admin.data.*') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <ellipse cx="12" cy="5.5" rx="7.5" ry="3" stroke="currentColor" stroke-width="1.7" />
                <path d="M4.5 5.5v12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3v-12m-15 6c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
            </svg>
            <span>Video library</span>
        </a>

        <a href="{{ route('admin.monitoring.index') }}" @if (request()->routeIs('admin.monitoring.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('admin.monitoring.*') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <path d="M8 5H5.5A1.5 1.5 0 0 0 4 6.5v13A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5v-13A1.5 1.5 0 0 0 18.5 5H16M8 11h8m-8 5h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                <rect x="8" y="3" width="8" height="4" rx="1" stroke="currentColor" stroke-width="1.7" />
            </svg>
            <span>Monitoring records</span>
        </a>

        <a href="{{ route('settings.index') }}#model-settings" @if (request()->routeIs('settings.index')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors {{ request()->routeIs('settings.index') ? 'bg-lagoon-50 text-lagoon-800 ring-1 ring-lagoon-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" aria-hidden="true">
                <path d="M4 7h5m4 0h7M4 17h9m4 0h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                <circle cx="11" cy="7" r="2" stroke="currentColor" stroke-width="1.7" />
                <circle cx="15" cy="17" r="2" stroke="currentColor" stroke-width="1.7" />
            </svg>
            <span>Detection engine</span>
        </a>
    </nav>
@endcan
