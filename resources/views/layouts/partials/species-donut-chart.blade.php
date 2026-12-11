@php
    $totalFish = $rows->sum('count');
    $palette = ['#0f766e', '#0369a1', '#7c3aed', '#b45309', '#be185d', '#4d7c0f', '#0891b2', '#4338ca', '#c2410c', '#15803d', '#64748b'];
    $cumulativeFish = 0;
    $segments = [];
    $legend = [];

    foreach ($rows->values() as $index => $row) {
        $color = $palette[$index];
        $start = $cumulativeFish / $totalFish * 100;
        $cumulativeFish += $row['count'];
        $end = $cumulativeFish / $totalFish * 100;
        $segments[] = sprintf('%s %.6F%% %.6F%%', $color, $start, $end);
        $legend[] = ['label' => $row['label'], 'count' => $row['count'], 'color' => $color, 'share' => $row['count'] / $totalFish * 100];
    }
@endphp

<figure class="grid min-w-0 items-center gap-5 sm:grid-cols-[auto_minmax(0,1fr)] xl:grid-cols-1 2xl:grid-cols-[auto_minmax(0,1fr)]" aria-label="{{ $chartLabel ?? 'Estimated fish by identified species' }}">
    <div class="mx-auto grid size-40 place-items-center rounded-full sm:size-44" style="background: conic-gradient({{ implode(', ', $segments) }})">
        <div class="grid size-28 place-content-center rounded-full bg-white text-center sm:size-32">
            <span class="text-3xl font-semibold tabular-nums tracking-tight text-slate-950">{{ number_format($totalFish) }}</span>
            <span class="mt-1 text-xs text-slate-600">{{ $totalLabel ?? 'Classified fish' }}</span>
        </div>
    </div>

    <ul class="min-w-0 divide-y divide-slate-100 text-sm" aria-label="{{ ($showShares ?? true) ? 'Species totals and percentages' : 'Species totals' }}">
        @foreach ($legend as $item)
            <li class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-2 py-2 first:pt-0 last:pb-0">
                <span aria-hidden="true" class="mt-1.5 size-2.5 rounded-full" style="background-color: {{ $item['color'] }}"></span>
                <span class="break-words font-medium text-slate-800">{{ $item['label'] }}</span>
                <span class="whitespace-nowrap text-right tabular-nums text-slate-600">
                    <span class="font-semibold text-slate-900">{{ number_format($item['count']) }}</span>
                    @if ($showShares ?? true)
                        <span class="text-xs">({{ number_format($item['share'], 1) }}%)</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ul>
</figure>
