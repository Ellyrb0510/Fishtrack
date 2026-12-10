<details class="rounded-xl border border-slate-200 bg-white">
    <summary class="cursor-pointer rounded-xl px-4 py-3 text-sm leading-5 font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">Detection and tracking records</summary>
    <div class="flex flex-col gap-4 px-4 pt-2 pb-4">
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">Detection records</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($processingJob->fish_detections_count) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">Track records</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($processingJob->fish_tracks_count) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">Estimated unique fish</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($processingJob->abundanceResults->sum('estimated_unique_fish')) }}</p>
            </div>
        </div>

        @if ($processingJob->abundanceResults->isNotEmpty())
            <div class="overflow-hidden rounded-xl border border-slate-200">
                <div class="border-b border-slate-100 px-4 py-3">
                    <h4 class="text-xs font-semibold text-slate-800">Abundance by model class</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[480px] text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Model class label</th>
                                <th scope="col" class="px-4 py-3">Mapped species</th>
                                <th scope="col" class="px-4 py-3 text-right">Detections</th>
                                <th scope="col" class="px-4 py-3 text-right">Unique fish</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($processingJob->abundanceResults as $abundanceResult)
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ $abundanceResult->class_label }} @if ($abundanceResult->is_unclassified || $abundanceResult->fish_species_id === null)<span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold uppercase text-amber-800">Unclassified</span>@endif</td>
                                    <td class="px-4 py-3">{{ $abundanceResult->fishSpecies?->name ?? 'Unmapped class' }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($abundanceResult->detection_count) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($abundanceResult->estimated_unique_fish) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</details>
