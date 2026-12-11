<article class="flex min-w-0 flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
    <div class="flex flex-col gap-1">
        <h3 class="text-sm font-semibold text-slate-900">Species distribution</h3>
        <p class="text-xs leading-5 text-slate-500">{{ $chartDescription ?? 'Each slice is a species’ share of classified fish estimates across completed surveys.' }}</p>
    </div>
    @if ($speciesDistribution->isNotEmpty())
        @include('layouts.partials.species-donut-chart', ['rows' => $speciesDistribution])
    @else
        <div class="grid min-h-56 place-items-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-5 py-8 text-center">
            <div class="flex max-w-sm flex-col items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-white text-lagoon-700 shadow-sm">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                        <path d="M4 19.5h16M6.5 16V11m5 5V5m5 11V8m4 8v-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <div class="flex flex-col gap-1">
                    <p class="text-sm font-semibold text-slate-800">No species results yet</p>
                    <p class="text-xs leading-5 text-slate-500">No classified fish have been counted in completed runs.</p>
                </div>
            </div>
        </div>
    @endif
</article>
