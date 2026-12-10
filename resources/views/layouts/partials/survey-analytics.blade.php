<section id="scientific-interpretation" aria-labelledby="survey-analytics-heading" class="flex scroll-mt-32 flex-col gap-4">
    <h2 id="survey-analytics-heading" class="text-xl font-semibold tracking-tight text-ocean-950">Survey analytics</h2>

    @if (! $scientificInterpretation)
        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700">This completed run has missing or inconsistent species counts. Survey metrics are unavailable for this run.</p>
    @else
        @php
            $report = $scientificInterpretation;
            $comparison = $report['comparison'];
            $metrics = [
                'abundance' => ['Estimated fish abundance', number_format($report['classified'] + $report['unclassified'])],
                'richness' => ['Species richness', number_format($report['richness'])],
                'shannon' => ['Shannon Diversity Index', $report['shannon'] === null ? 'Not applicable' : number_format($report['shannon'], 3)],
                'evenness' => ['Pielou’s Evenness', $report['evenness'] === null ? 'Not applicable' : number_format($report['evenness'], 3)],
            ];
            $valueGuides = [
                'abundance' => [
                    '0' => 'The model returned no fish tracks for this video. Fish may still have been present at the site.',
                    'Lower than a comparable survey' => 'Fewer fish were estimated from the recorded footage.',
                    'Higher than a comparable survey' => 'More fish were estimated from the recorded footage.',
                    'What affects the estimate' => 'Video coverage, detection conditions, and tracking accuracy affect the count.',
                ],
                'richness' => [
                    '0' => 'No target species were identified among the tracked fish.',
                    '1' => 'The classified estimates came from a single target species.',
                    'Lower or higher in a comparable survey' => 'Fewer or more distinct target species were recorded. A species counts once regardless of its abundance.',
                ],
                'shannon' => [
                    'Not applicable' => 'The sample contains no classified fish.',
                    '0' => 'All classified fish belong to one species.',
                    'Closer to 0 with several species' => 'The estimated counts are concentrated in one or a few species.',
                    'Closer to the maximum at the same richness' => 'Estimated counts are more evenly shared across the observed species. The maximum rises as more species are observed.',
                ],
                'evenness' => [
                    'Closer to 0' => 'Most estimated classified fish belong to one species.',
                    'Closer to 1' => 'Estimated counts are more evenly shared across species.',
                    '1' => 'Every observed species has the same estimated count.',
                    'Not applicable' => 'The sample has fewer than two observed target species.',
                ],
                'relative' => [
                    '0%' => 'The species had no classified fish tracks in this sample. Shares require at least one classified fish overall.',
                    'Smaller or larger share' => 'The species accounts for a smaller or larger fraction of the classified fish. A larger share can also result from lower counts in other species.',
                    '100%' => 'Every classified fish in the sample was assigned to that species.',
                ],
            ];
        @endphp

        @if ($comparison)
            <p class="text-sm text-slate-700">Reference survey <a href="{{ route($sessionRoute, ['monitoringSession' => $comparison['survey'], 'tab' => 'analysis']) }}" class="font-semibold text-lagoon-800 underline underline-offset-4">{{ $comparison['survey']->title }}</a>{{ $comparison['survey']->survey_date?->format(' · M j, Y') }}.</p>
        @endif

        <div class="grid items-start gap-3 sm:grid-cols-2 2xl:grid-cols-4">
            @foreach ($metrics as $metric => [$title, $value])
                <article aria-labelledby="survey-metric-{{ $metric }}" class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex flex-col gap-2 px-4 py-4 sm:min-h-36 sm:px-5">
                        <h3 id="survey-metric-{{ $metric }}" class="text-sm font-semibold text-ocean-950">{{ $title }}</h3>
                        <div class="flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
                            <p class="font-semibold tracking-tight text-lagoon-800 tabular-nums {{ $value === 'Not applicable' ? 'text-lg leading-8' : 'text-3xl leading-8' }}">{{ $value }}</p>
                            @if ($metric === 'abundance')
                                <span class="text-xs leading-5 text-slate-600">{{ number_format($report['classified']) }} classified · {{ number_format($report['unclassified']) }} unclassified</span>
                            @endif
                            @if ($metric === 'shannon' && $report['shannon_max'] !== null)
                                <span class="text-xs leading-5 text-slate-600 tabular-nums">
                                    <span class="sr-only">Theoretical maximum for this survey’s richness is {{ number_format($report['shannon_max'], 3) }}.</span>
                                    <span aria-hidden="true">Max. {{ number_format($report['shannon_max'], 3) }}</span>
                                </span>
                            @endif
                        </div>
                        <p class="text-xs leading-5 text-slate-700">{{ $report['explanations'][$metric] }}</p>
                    </div>
                    @if ($comparison)
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1 border-t border-slate-100 px-4 py-2 text-xs leading-5 text-slate-600 sm:px-5">
                            <p>Reference value {{ $comparison['changes'][$metric]['previous'] }}</p>
                            <p class="font-semibold text-ocean-950">{{ $comparison['changes'][$metric]['change'] }}</p>
                        </div>
                    @endif
                    @include('layouts.partials.metric-value-guide', ['valueMeanings' => $valueGuides[$metric]])
                </article>
            @endforeach
        </div>

        <article aria-labelledby="survey-metric-relative-abundance" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="grid gap-4 px-4 py-4 sm:px-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] lg:gap-8">
                <div class="flex min-w-0 flex-col gap-1.5">
                    <h3 id="survey-metric-relative-abundance" class="text-sm font-semibold text-ocean-950">Relative abundance</h3>
                    <p class="text-xs leading-5 text-slate-700">{{ $report['composition'] }}</p>
                    @if ($report['unclassified'] > 0)
                        <p class="text-xs leading-5 text-slate-600">The species shares and diversity metrics cover only the classified portion of the sample.</p>
                    @endif
                </div>
                @if ($report['species'])
                    <ul class="flex min-w-0 flex-col gap-3 text-sm" aria-label="Estimated abundance and relative share by species">
                        @foreach ($report['species'] as $entry)
                            <li class="flex flex-col gap-1.5">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="min-w-0 wrap-break-word font-medium text-slate-700">{{ $entry['name'] }}</span>
                                    <span class="flex shrink-0 items-baseline gap-2 tabular-nums">
                                        <span class="text-xs text-slate-600">{{ number_format($entry['count']) }} fish</span>
                                        <span class="font-semibold text-lagoon-800">{{ $entry['share'] < 0.005 ? '<0.01' : rtrim(rtrim(number_format($entry['share'], 2), '0'), '.') }}%</span>
                                    </span>
                                </div>
                                <div aria-hidden="true" class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-lagoon-700" style="width: {{ $entry['share'] }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @include('layouts.partials.metric-value-guide', ['valueMeanings' => $valueGuides['relative'], 'wide' => true])
        </article>

        <div class="flex flex-col gap-1 text-xs leading-5 text-slate-600">
            @if ($report['recalculated'])
                <p>FishTrack calculated these indices from the saved track counts because the stored biodiversity summary was missing or inconsistent.</p>
            @endif
            @if ($comparison)
                <p>Differences describe the two recorded samples at the precision shown. Reef-wide or statistically significant change requires further analysis.</p>
            @else
                <p>A comparison is available when there is an earlier completed survey at the same site with the same sampling protocol, effort, recorded model checkpoint, and confidence threshold.</p>
            @endif
        </div>
    @endif

    @include('layouts.partials.biodiversity-scientific-basis')
</section>
