@if ($analysisJob === null)
    <section class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center">
        <h2 class="font-semibold text-slate-900">No analysis yet</h2>
        @if (! $archived)
            @can('process', $monitoringSession)
                <p class="mt-2 text-sm text-slate-600">Open <a href="{{ route($sessionRoute, $sessionRouteParameters) }}" class="font-semibold text-lagoon-800 underline underline-offset-4">Survey details</a> to start analysis.</p>
            @endcan
        @endif
    </section>
@else
    @if ($analysisJob->status === 'completed' || ($analysisJob->processing_mode === 'model' && in_array($analysisJob->status, ['queued', 'processing'], true)))
        @include('monitoring-sessions.live-processing', ['job' => $analysisJob])
    @else
        <section class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="font-semibold text-slate-900">{{ Str::headline($analysisJob->status) }}</h2>
            <p class="text-sm text-slate-600">
                {{ match ($analysisJob->status) {
                    'failed' => $analysisJob->error_message ?? 'Analysis failed.',
                    'cancelled' => 'Analysis cancelled.',
                    default => 'This run is waiting for results.',
                } }}
            </p>
            @if (! $archived && ! $activeJob && ! $completedProcessingJob && in_array($analysisJob->status, ['failed', 'cancelled'], true))
                @can('process', $monitoringSession)
                    @include('monitoring-sessions.analysis-start-form', ['buttonLabel' => 'Retry analysis'])
                @endcan
            @endif
        </section>
    @endif

    @if ($analysisJob->status === 'completed')
        @if ($analysisJob->processing_mode === 'model')
            @include('layouts.partials.survey-analytics')
        @elseif ($analysisJob->biodiversityResult)
            @php($biodiversityResult = $analysisJob->biodiversityResult)
            <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4" aria-labelledby="simulated-biodiversity-heading">
                <h2 id="simulated-biodiversity-heading" class="text-sm font-semibold text-slate-900">Simulated biodiversity</h2>
                <dl class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-xs font-medium text-slate-600">Species richness</dt>
                        <dd class="mt-1 text-lg font-semibold text-slate-900">{{ number_format($biodiversityResult->observed_species_richness) }}</dd>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-xs font-medium text-slate-600">Shannon Diversity Index</dt>
                        <dd class="mt-1 text-lg font-semibold text-slate-900">{{ number_format((float) $biodiversityResult->shannon_index, 3) }}</dd>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-xs font-medium text-slate-600">Species evenness</dt>
                        <dd class="mt-1 text-lg font-semibold text-slate-900">{{ $biodiversityResult->species_evenness === null ? '—' : number_format((float) $biodiversityResult->species_evenness, 3) }}</dd>
                    </div>
                </dl>
            </section>
        @endif

        @include('monitoring-sessions.analysis-records', ['processingJob' => $analysisJob])
    @endif
@endif
