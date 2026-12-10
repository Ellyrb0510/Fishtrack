<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"
    class="size-10 shrink-0 rounded-xl p-2.5 {{ match ($icon) {
        'users', 'shield' => 'bg-sky-50 text-sky-800',
        'active', 'report' => 'bg-emerald-50 text-emerald-700',
        'inactive' => 'bg-slate-100 text-slate-600',
        'storage', 'engine' => 'bg-indigo-50 text-indigo-700',
        default => 'bg-lagoon-50 text-lagoon-700',
    } }}">
    @switch($icon)
        @case('users')
            <circle cx="9" cy="8" r="3" />
            <path d="M3.5 19v-1.5A4.5 4.5 0 0 1 8 13h2a4.5 4.5 0 0 1 4.5 4.5V19m6 0v-1.5a4.5 4.5 0 0 0-3.5-4.4M15.5 5.2a3 3 0 0 1 0 5.6" />
            @break
        @case('active')
        @case('inactive')
            <circle cx="9" cy="8" r="3" />
            <path d="M3 20v-1.5A5.5 5.5 0 0 1 8.5 13h1a5.5 5.5 0 0 1 5.5 5.5V20" />
            @if ($icon === 'active')
                <path d="m15.5 9.5 2 2 4-4.5" />
            @else
                <path d="M16 9.5h5" />
            @endif
            @break
        @case('shield')
            <path d="m12 3 8 3v5c0 4.7-3 8.2-8 10-5-1.8-8-5.3-8-10V6l8-3Z" />
            <path d="m8.5 12 2.3 2.3 4.7-4.8" />
            @break
        @case('surveys')
            <path d="M8 5H5.5A1.5 1.5 0 0 0 4 6.5v13A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5v-13A1.5 1.5 0 0 0 18.5 5H16M8 11h8m-8 5h6" />
            <rect x="8" y="3" width="8" height="4" rx="1" />
            @break
        @case('report')
            <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Z M14 3v5h5m-11 6 2.5 2.5 4.5-5" />
            @break
        @case('storage')
            <ellipse cx="12" cy="5.5" rx="7.5" ry="3" />
            <path d="M4.5 5.5v12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3v-12m-15 6c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3" />
            @break
        @case('video')
            <rect x="3" y="5" width="12.5" height="14" rx="2" />
            <path d="m15.5 10 5-3v10l-5-3" />
            @break
        @case('engine')
            <path d="M4 7h5m4 0h7M4 17h9m4 0h3" />
            <circle cx="11" cy="7" r="2" />
            <circle cx="15" cy="17" r="2" />
            @break
    @endswitch
</svg>
