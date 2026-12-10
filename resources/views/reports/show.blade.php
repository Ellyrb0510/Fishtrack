@extends('layouts.app')

@section('title', 'Monitoring report')
@section('page-heading', $adminView ? 'Administration' : 'Reports')

@section('content')
    <div class="report-page mx-auto flex w-full max-w-7xl flex-col gap-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-2">
                <a href="{{ $backUrl }}" data-print-hide class="w-fit text-sm font-semibold text-lagoon-700 hover:text-lagoon-800">← {{ $backLabel }}</a>
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">FishTrack survey report{{ $archived ? ' · Archived' : '' }}</p>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">{{ $monitoringSession->title }}</h2>
                <p class="text-sm leading-6 text-slate-600">
                    {{ $monitoringSession->study_site }}
                    <span aria-hidden="true">·</span>
                    {{ $monitoringSession->survey_date?->format('F j, Y') ?? 'Survey date not set' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-3" data-print-hide>
                @if ($processingJob)
                    <a href="{{ $csvUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                        Download CSV
                    </a>
                    <button type="button" data-report-print class="inline-flex min-h-11 items-center justify-center rounded-xl border border-lagoon-700 bg-lagoon-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-lagoon-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                        Print / Save PDF
                    </button>
                @endif
                @if ($processingJob && $processingJob->annotated_video_path)
                    <a href="{{ route('processing-jobs.annotated-video', $processingJob) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                        View annotated video
                    </a>
                @endif
                <a href="{{ route($sessionRoute, $sessionRouteParameters) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-lagoon-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-lagoon-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                    Open session
                </a>
            </div>
        </header>

        @if (! $processingJob)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6" aria-labelledby="report-not-ready-heading">
                <h2 id="report-not-ready-heading" class="text-base font-semibold text-amber-950">This report is not ready yet</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-amber-900">A report appears after a real model-processing run completes. Open this session to check its processing status or start a run.</p>
            </section>
        @else
            <section class="report-section grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Report summary">
                <article class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02]">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Estimated fish</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($totalEstimatedFish) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Unique tracked fish, including unclassified records</p>
                </article>
                <article class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02]">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Frame detections</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($totalDetectionCount) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Model detections across processed frames</p>
                </article>
                <article class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02]">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Species richness</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">{{ isset($biodiversity['richness']) ? number_format($biodiversity['richness']) : '—' }}</p>
                    <p class="mt-1 text-xs text-slate-500">Classified species; unclassified fish excluded</p>
                </article>
                <article class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02]">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Shannon diversity</p>
                    <p class="mt-3 font-semibold tracking-tight text-slate-950 {{ $biodiversity !== null && $biodiversity['shannon'] === null ? 'text-lg' : 'text-3xl' }}">{{ isset($biodiversity['shannon']) ? number_format($biodiversity['shannon'], 3) : ($biodiversity === null ? '—' : 'Not applicable') }}</p>
                    <p class="mt-1 text-xs text-slate-500">Calculated from classified unique-fish estimates</p>
                </article>
            </section>

            <section class="report-section grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,0.8fr)]">
                <article class="report-card overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.02]">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h2 class="text-sm font-semibold text-slate-900">Species abundance</h2>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Relative abundance is the share of tracked fish estimates, including the unclassified category.</p>
                    </div>
                    @if ($abundanceRows->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="report-table min-w-full divide-y divide-slate-100 text-left">
                                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th scope="col" class="px-5 py-3 sm:px-6">Model class</th>
                                        <th scope="col" class="px-5 py-3 text-right">Detections</th>
                                        <th scope="col" class="px-5 py-3 text-right">Unique fish</th>
                                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Relative abundance</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    @foreach ($abundanceRows as $row)
                                        <tr>
                                            <th scope="row" class="px-5 py-4 font-medium text-slate-800 sm:px-6">
                                                {{ $row['species_name'] ?? $row['class_label'] }}
                                                @if ($row['is_unclassified'])
                                                    <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-slate-600">Unclassified</span>
                                                @endif
                                            </th>
                                            <td class="px-5 py-4 text-right tabular-nums text-slate-600">{{ number_format($row['detection_count']) }}</td>
                                            <td class="px-5 py-4 text-right tabular-nums font-semibold text-slate-900">{{ number_format($row['estimated_unique_fish']) }}</td>
                                            <td class="px-5 py-4 text-right tabular-nums text-slate-600 sm:px-6">{{ number_format($row['relative_abundance'], 1) }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="px-5 py-8 text-sm text-slate-500 sm:px-6">The completed run has no class abundance records.</p>
                    @endif
                </article>

                <article class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <h2 class="text-sm font-semibold text-slate-900">Relative abundance chart</h2>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Each bar shows the tracked-fish share for a model class.</p>
                    @if ($abundanceRows->isNotEmpty())
                        <ul class="mt-6 flex flex-col gap-5">
                            @foreach ($abundanceRows as $row)
                                <li>
                                    <div class="mb-2 flex items-center justify-between gap-3 text-xs">
                                        <span class="truncate font-medium text-slate-700">{{ $row['species_name'] ?? $row['class_label'] }}</span>
                                        <span class="shrink-0 tabular-nums text-slate-500">{{ number_format($row['relative_abundance'], 1) }}%</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $row['class_label'] }}: {{ number_format($row['relative_abundance'], 1) }} percent relative abundance">
                                        <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-600" style="width: {{ $row['relative_abundance'] }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-6 text-sm text-slate-500">No abundance data is available for this run.</p>
                    @endif
                </article>
            </section>

            <section class="report-section grid gap-6 lg:grid-cols-2">
                <article class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <h2 class="text-sm font-semibold text-slate-900">Biodiversity indicators</h2>
                    <dl class="mt-5 grid grid-cols-2 gap-4">
                        <div class="rounded-xl bg-slate-50 p-4">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Classified fish</dt>
                            <dd class="mt-2 text-xl font-semibold text-slate-900">{{ isset($biodiversity['classified']) ? number_format($biodiversity['classified']) : '—' }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Species evenness</dt>
                            <dd class="mt-2 text-xl font-semibold text-slate-900">{{ isset($biodiversity['evenness']) ? number_format($biodiversity['evenness'], 3) : ($biodiversity === null ? '—' : 'Not applicable') }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4 text-xs leading-5 text-slate-500">Unclassified fish are excluded from richness, Shannon diversity, and evenness because they cannot be assigned to a supported species.</p>
                </article>

                <article class="report-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <h2 class="text-sm font-semibold text-slate-900">Survey and processing details</h2>
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500">Source video</dt>
                            <dd class="mt-1 break-words font-medium text-slate-800">{{ $monitoringSession->video?->original_filename ?? 'Unavailable' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Run completed</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ $processingJob->completed_at?->copy()->setTimezone(config('app.survey_timezone'))->format('M j, Y g:i A P') ?? 'Date unavailable' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Model confidence threshold</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ $processingJob->confidence_threshold === null ? 'Not recorded' : number_format((float) $processingJob->confidence_threshold, 3) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Processing method</dt>
                            <dd class="mt-1 font-medium text-slate-800">YOLO with ByteTrack</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Video coverage</dt>
                            <dd class="mt-1 font-medium text-slate-800">
                                @if ($processingJob->frames_processed === null)
                                    Not recorded
                                @elseif ($processingJob->source_frame_count === null)
                                    {{ number_format($processingJob->frames_processed) }} frames decoded. The source frame total is unknown.
                                @else
                                    {{ number_format($processingJob->frames_processed) }} frames decoded ({{ number_format($processingJob->source_frame_count) }} reported by the source).
                                @endif
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Model checkpoint (SHA-256)</dt>
                            <dd class="mt-1 break-all text-xs text-slate-800">{{ $processingJob->model_sha256 ?? 'Not recorded' }}</dd>
                        </div>
                    </dl>
                </article>
            </section>

            <aside class="report-note rounded-2xl border border-cyan-100 bg-cyan-50/70 p-5 sm:p-6">
                <h2 class="text-sm font-semibold text-cyan-950">How to interpret these estimates</h2>
                <p class="mt-2 text-sm leading-6 text-cyan-950/80">These indicators summarize detections from the installed model and video. Fish can be missed when obscured, too small, or outside the model's supported classes; tracking may also split one fish into multiple tracks or merge nearby fish. Treat abundance and biodiversity values as estimates, not a complete reef census.</p>
            </aside>
        @endif
    </div>
@endsection
