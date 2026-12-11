@php
    $values = $rows->pluck($metric)->filter(static fn ($value): bool => $value !== null);
    $countMetric = in_array($metric, ['count', 'richness'], true);
    $maximum = match ($metric) {
        'evenness' => 1,
        'shannon' => max(1, ceil((float) $values->max())),
        default => max(2, (int) ceil((int) $values->max() / 2) * 2),
    };
    $axisDecimals = $countMetric ? 0 : 1;
    $valueDecimals = $countMetric ? 0 : 3;
@endphp

<figure data-dashboard-chart="{{ $metric }}" @if ($metric !== 'count') hidden @endif class="min-w-0">
    <figcaption class="mb-4 text-xs leading-5 text-slate-600">{{ $description }}</figcaption>

    @if ($values->isEmpty())
        <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center text-sm text-slate-600">{{ $emptyMessage ?? 'This measure is unavailable for these surveys.' }}</p>
    @else
        <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-2">
            <div class="flex h-44 flex-col justify-between text-right text-xs tabular-nums text-slate-500" aria-hidden="true">
                @foreach ([$maximum, $maximum / 2, 0] as $tick)
                    <span>{{ number_format($tick, $axisDecimals) }}</span>
                @endforeach
            </div>

            <div class="min-w-0 overflow-x-auto px-1 pb-2" tabindex="0" role="group" aria-label="{{ $title }} chart">
                <div class="relative" style="min-width: {{ $rows->count() * 5.5 }}rem">
                    <div class="pointer-events-none absolute inset-x-0 top-0 flex h-44 flex-col justify-between" aria-hidden="true">
                        <span class="border-t border-slate-200"></span>
                        <span class="border-t border-slate-200"></span>
                        <span class="border-t border-slate-300"></span>
                    </div>
                    <ul class="relative grid gap-3" style="grid-template-columns: repeat({{ $rows->count() }}, minmax(4.75rem, 1fr))">
                        @foreach ($rows as $row)
                            @php($value = $row[$metric])
                            <li class="grid min-w-0 gap-1 text-center">
                                <div aria-hidden="true" class="flex h-44 items-end justify-center">
                                    @if ($value !== null && $value > 0)
                                        <div class="w-full max-w-14 rounded-t-md bg-linear-to-t from-lagoon-800 to-teal-500" style="height: {{ number_format(min(100, $value / $maximum * 100), 4, '.', '') }}%"></div>
                                    @endif
                                </div>
                                <span class="mt-1 text-sm font-semibold tabular-nums text-slate-950" @if ($value === null) aria-label="Unavailable" @endif>{{ $value === null ? '—' : number_format($value, $valueDecimals) }}</span>
                                <a href="{{ route($sessionDetailRoute, $row['id']) }}" title="{{ $row['label'] }}" class="min-w-0 truncate text-xs font-semibold text-lagoon-700 hover:underline">{{ $row['label'] }}</a>
                                <span class="text-[10px] leading-4 text-slate-500">{{ $row['date'] ?? 'Undated' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif
</figure>
