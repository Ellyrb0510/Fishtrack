<svg viewBox="0 0 24 24" class="{{ $iconClasses ?? 'size-6' }}" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($icon)
        @case('scan')
            <path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3m0 8v3a2 2 0 0 1-2 2h-3m-8 0H5a2 2 0 0 1-2-2v-3M3 12h18"/>
            @break
        @case('fish')
            <path d="M3 12c3-4.5 6-6 9-6 2.6 0 4.5 1.2 6 3l3-2v10l-3-2c-1.5 1.8-3.4 3-6 3-3 0-6-1.5-9-6Z"/>
            <path d="M9 11h.01"/>
            @break
        @case('count')
            <circle cx="9" cy="11" r="5"/>
            <path d="m8 11 1 1 2-2m6-3h4m-4 5h4M4 20h17"/>
            @break
        @case('video')
            <rect x="3" y="5" width="13" height="14" rx="2"/>
            <path d="m16 10 5-3v10l-5-3"/>
            @break
        @case('chart')
            <path d="M3 3v17h18M7 16v-4m5 4V7m5 9v-6"/>
            @break
        @case('history')
            <path d="M3 12a9 9 0 1 1 3 6.7M3 6v6h6m3-5v5l3 2"/>
            @break
        @case('report')
            <path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Zm0 0v7h7M8 14h8m-8 3h5"/>
            @break
        @case('pin')
            <path d="M19 10c0 5-7 11-7 11s-7-6-7-11a7 7 0 1 1 14 0Z"/>
            <circle cx="12" cy="10" r="2"/>
            @break
        @case('arrow')
            <path d="M4 12h15m-6-6 6 6-6 6"/>
            @break
        @case('arrow-left')
            <path d="M20 12H5m6-6-6 6 6 6"/>
            @break
        @case('pause')
            <rect x="6" y="4" width="4" height="16" rx="1" fill="currentColor" stroke="none"/>
            <rect x="14" y="4" width="4" height="16" rx="1" fill="currentColor" stroke="none"/>
            @break
        @case('play')
            <path d="m8 5 11 7-11 7V5Z" fill="currentColor" stroke="none"/>
            @break
    @endswitch
</svg>
