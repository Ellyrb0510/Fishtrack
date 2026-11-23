@php
    $isLive = $job->status !== 'completed';
    $annotatedVideoUrl = ! $isLive && $job->annotated_video_path
        ? route('processing-jobs.annotated-video', $job)
        : null;
@endphp

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="analysis-preview-heading"
    @if ($isLive) data-processing-preview data-status-url="{{ route('processing-jobs.status', $job) }}" @endif>
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
        <div class="flex flex-col gap-1">
            <h2 id="analysis-preview-heading" class="text-lg font-semibold tracking-tight text-slate-900">{{ $isLive ? 'Live detection preview' : 'Annotated video' }}</h2>
            @if ($job->processing_mode === 'mock')
                <p class="text-xs font-medium text-amber-800">Simulated run</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <p role="status" data-preview-stage data-stage="{{ $analysisStage }}" class="rounded-full bg-cyan-50 px-3 py-1.5 text-sm font-semibold text-cyan-900 data-[stage=queued]:bg-amber-50 data-[stage=queued]:text-amber-900 data-[stage=completed]:bg-teal-50 data-[stage=completed]:text-teal-900">
                {{ $analysisStage === 'saving' ? 'Saving results' : Str::headline($analysisStage) }}
            </p>
            @can('process', $monitoringSession)
                @if ($job->canBeCancelled())
                    <form method="POST" action="{{ route('processing-jobs.cancel', $job) }}" data-preview-cancel-form>
                        @csrf
                        <button type="submit" class="rounded-xl border border-rose-200 bg-white px-3 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700">Cancel analysis</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid md:grid-cols-[minmax(0,1fr)_minmax(14rem,0.42fr)]">
        <div class="flex min-w-0 flex-col">
            <div class="relative grid aspect-video min-h-56 max-h-[36rem] place-items-center bg-slate-950">
                @if ($isLive)
                    <img data-preview-image hidden class="absolute inset-0 size-full object-contain" alt="Latest processed frame with fish detections">
                    <div data-preview-placeholder class="flex flex-col items-center gap-3 p-6 text-center text-sm text-slate-300">
                        <span aria-hidden="true" class="size-7 animate-spin rounded-full border-2 border-slate-700 border-t-teal-300 motion-reduce:animate-none"></span>
                        <span>Waiting for the first processed frame.</span>
                    </div>
                @elseif ($annotatedVideoUrl)
                    <video controls playsinline preload="metadata" class="absolute inset-0 size-full object-contain" aria-label="Annotated survey video" src="{{ $annotatedVideoUrl }}"></video>
                @else
                    <p class="p-6 text-center text-sm text-slate-300">No annotated video is available for this run.</p>
                @endif
            </div>

            @if ($isLive)
                <div class="flex flex-col gap-3 p-5 sm:px-6">
                    <div class="flex flex-col gap-2 text-sm font-medium text-slate-700">
                        <span data-preview-frame-count>Waiting for frame information</span>
                        <progress data-preview-progress max="100" aria-label="Video processing progress" class="block h-2.5 w-full accent-teal-700"></progress>
                    </div>
                    <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-600">
                        <p><span data-preview-time-label>{{ $analysisStage === 'queued' ? 'Time in queue' : 'Elapsed' }}</span> <span data-preview-time class="font-semibold tabular-nums text-slate-900">&mdash;</span></p>
                        <p data-preview-detections hidden>Detections on latest frame <span data-preview-detections-count class="font-semibold tabular-nums text-slate-900"></span></p>
                    </div>
                    <p data-preview-message class="text-sm text-slate-600">{{ match ($analysisStage) {
                        'queued' => 'Waiting for analysis to start.',
                        'cancelling' => 'Cancellation requested. Waiting for the current frame to finish.',
                        'saving' => 'Saving detections and tracks.',
                        default => 'Analyzing survey footage.',
                    } }}</p>
                    <noscript><p class="text-sm text-slate-600">Refresh this tab to check progress and load results.</p></noscript>
                </div>
            @elseif ($annotatedVideoUrl)
                <a href="{{ $annotatedVideoUrl }}" download class="w-fit px-5 py-4 text-sm font-semibold text-lagoon-800 hover:underline sm:px-6">Download annotated video</a>
            @endif
        </div>

        <section class="relative min-w-0 border-t border-slate-200 bg-slate-50 md:border-t-0 md:border-l" aria-labelledby="analysis-species-heading">
            <div class="flex flex-col gap-4 p-5 md:absolute md:inset-0">
                <div class="flex flex-col gap-1">
                    <h3 id="analysis-species-heading" class="font-semibold text-slate-900">Tracked fish by species</h3>
                    <p class="text-xs leading-5 text-slate-600">{{ $isLive ? 'Species assignments may change during analysis.' : 'Track IDs match the labels in the annotated video.' }}</p>
                </div>
                @if ($isLive)
                    <p data-preview-species-empty class="text-sm text-slate-600">Waiting for species counts.</p>
                    <ul data-preview-species-list hidden class="grid max-h-64 min-h-0 content-start gap-2 overflow-y-auto md:max-h-none"></ul>
                    <template data-preview-species-row>
                        <li class="grid gap-1 rounded-lg border border-slate-200 bg-white px-3 py-2">
                            <div class="flex items-start justify-between gap-2 text-sm">
                                <span data-preview-species-label class="min-w-0 wrap-break-word font-medium text-slate-800"></span>
                                <span data-preview-species-count class="shrink-0 font-semibold tabular-nums text-teal-900"></span>
                            </div>
                            <p data-preview-track-ids class="wrap-break-word text-xs leading-5 text-slate-600"></p>
                        </li>
                    </template>
                @elseif ($speciesTracks->isEmpty())
                    <p class="text-sm text-slate-600">No saved fish tracks for this run.</p>
                @else
                    <ul class="grid max-h-64 min-h-0 content-start gap-2 overflow-y-auto md:max-h-none">
                        @foreach ($speciesTracks as $classLabel => $tracks)
                            <li class="grid gap-1 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                <div class="flex items-start justify-between gap-2 text-sm">
                                    <span class="min-w-0 wrap-break-word font-medium text-slate-800">{{ $classLabel }}</span>
                                    <span class="shrink-0 font-semibold tabular-nums text-teal-900">{{ number_format($tracks->count()) }}</span>
                                </div>
                                <p class="wrap-break-word text-xs leading-5 text-slate-600">Track IDs {{ $tracks->pluck('external_track_id')->map(fn ($id) => '#'.$id)->implode(', ') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</section>
