@extends('layouts.app')

@section('title', $monitoringSession->title)
@section('page-heading', 'Monitoring session')

@section('content')
    @php
        $completedProcessingJob = $monitoringSession->latestCompletedProcessingJob;
        $analysisUrl = route($sessionRoute, [...$sessionRouteParameters, 'tab' => 'analysis']);
        $sessionStatus = $activeJob?->status ?? ($completedProcessingJob ? 'completed' : $monitoringSession->status);
    @endphp

    <div class="flex flex-col gap-8">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-900">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="flex flex-col gap-1 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <a href="{{ $backUrl }}" class="inline-flex w-fit items-center gap-2 text-sm font-semibold text-lagoon-700 transition hover:text-lagoon-800">
            <span aria-hidden="true">←</span>
            {{ $backLabel }}
        </a>

        <nav aria-label="Monitoring session" class="flex flex-wrap items-center gap-1 border-b border-slate-200">
            <a href="{{ route($sessionRoute, $sessionRouteParameters) }}" @if (! $showAnalysis) aria-current="page" @endif class="inline-flex min-h-12 items-center rounded-t-lg border-b-2 border-transparent px-4 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 aria-[current=page]:border-lagoon-700 aria-[current=page]:bg-lagoon-50 aria-[current=page]:text-lagoon-800 focus-visible:outline-2 focus-visible:outline-lagoon-700">Survey details</a>
            <a href="{{ $analysisUrl }}" @if ($showAnalysis) aria-current="page" @endif class="inline-flex min-h-12 items-center rounded-t-lg border-b-2 border-transparent px-4 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 aria-[current=page]:border-lagoon-700 aria-[current=page]:bg-lagoon-50 aria-[current=page]:text-lagoon-800 focus-visible:outline-2 focus-visible:outline-lagoon-700">Analysis</a>
        </nav>

        @if ($showAnalysis)
            @include('monitoring-sessions.analysis')
        @else
            <section class="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]" aria-label="Original survey and session details">
                <article class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-base font-semibold text-slate-900">Original survey video</h2>
                        <p class="text-sm leading-6 text-slate-500">The source file linked to this session.</p>
                    </div>
                    @include('videos.player', [
                        'video' => $monitoringSession->video,
                        'playerClass' => 'aspect-video max-h-[420px] w-full rounded-xl bg-slate-950 object-contain',
                        'playerLabel' => 'Original video: '.$monitoringSession->video->original_filename,
                    ])
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="wrap-break-word text-sm font-semibold text-slate-800">{{ $monitoringSession->video->original_filename }}</p>
                            <p class="text-xs text-slate-500">{{ number_format($monitoringSession->video->file_size / 1048576, 1) }} MB · Uploaded {{ $monitoringSession->video->created_at->diffForHumans() }}</p>
                        </div>

                        @if ($activeJob || $completedProcessingJob)
                            <a href="{{ $analysisUrl }}" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-xl bg-lagoon-800 px-4 py-2 text-sm font-semibold text-white hover:bg-ocean-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700 sm:w-fit">
                                {{ $activeJob ? 'View analysis' : 'View results' }}
                            </a>
                        @else
                            @if (! $archived)
                                @can('process', $monitoringSession)
                                    @include('monitoring-sessions.analysis-start-form', ['buttonLabel' => 'Analyze video'])
                                @endcan
                            @endif
                        @endif
                    </div>
                </article>

                <article aria-labelledby="survey-details-title" class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 flex-col gap-1">
                            <h2 id="survey-details-title" class="wrap-break-word text-xl font-semibold tracking-tight text-slate-900">{{ $monitoringSession->title }}</h2>
                            @if ($adminView)
                                <p class="wrap-break-word text-sm text-slate-600">Survey owner: {{ $monitoringSession->user->name }}</p>
                            @endif
                        </div>
                        <p @class([
                            'shrink-0 rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-teal-50 text-teal-800' => $sessionStatus === 'completed',
                            'bg-slate-100 text-slate-700' => $sessionStatus !== 'completed',
                        ])><span class="sr-only">Session status: </span>{{ Str::headline($sessionStatus) }}{{ $archived ? ' · Archived' : '' }}</p>
                    </div>

                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50 p-4 sm:col-span-2">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">Survey site</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $monitoringSession->study_site }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">Survey date</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $monitoringSession->survey_date?->format('M j, Y') ?? 'Not set' }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500">Session created</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $monitoringSession->created_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    </dl>

                    @if ($processingJobs->isNotEmpty())
                        <details class="rounded-xl border border-slate-200 bg-white">
                            <summary class="cursor-pointer rounded-xl px-4 py-3 text-sm leading-5 font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">Processing history</summary>
                            <ul class="divide-y divide-slate-100 px-4 pt-2 pb-4">
                                @foreach ($processingJobs as $previousJob)
                                    <li>
                                        <a href="{{ route($sessionRoute, [...$sessionRouteParameters, 'tab' => 'analysis', 'run' => $previousJob->id]) }}" class="flex flex-wrap items-center justify-between gap-x-4 rounded-lg px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                                            <span class="font-semibold">Run #{{ $previousJob->id }}{{ $previousJob->processing_mode === 'mock' ? ' · Simulated' : '' }}</span>
                                            <span>{{ Str::headline($previousJob->status) }} · {{ $previousJob->created_at->format('M j, Y g:i A') }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif

                    @if ($monitoringSession->sampling_protocol)
                        <p class="text-sm text-slate-700"><span class="font-semibold text-ocean-950">Sampling protocol</span> {{ $monitoringSession->sampling_protocol }} · {{ number_format($monitoringSession->sampling_effort_seconds) }} seconds surveyed</p>
                    @endif

                    @if ($monitoringSession->notes)
                        <div class="border-t border-slate-100 pt-4">
                            <h3 class="text-xs font-semibold text-slate-700">Field notes</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $monitoringSession->notes }}</p>
                        </div>
                    @endif

                    @if ($adminView)
                        @if (! $archived && $activeJob === null)
                            @can('update', $monitoringSession)
                                <details class="border-t border-slate-100 pt-4" @if ($errors->any()) open @endif>
                                    <summary class="cursor-pointer text-sm font-semibold text-lagoon-700">Edit survey details</summary>
                                    <form method="POST" action="{{ route('admin.monitoring.update', $monitoringSession) }}" class="mt-4 grid gap-3">
                                        @csrf
                                        @method('PATCH')
                                        <label class="grid gap-1 text-sm font-medium text-slate-700">Session name
                                            <input name="title" value="{{ old('title', $monitoringSession->title) }}" required maxlength="150" class="min-h-11 rounded-xl border border-slate-300 px-3">
                                        </label>
                                        <label class="grid gap-1 text-sm font-medium text-slate-700">Survey site
                                            <input name="study_site" value="{{ old('study_site', $monitoringSession->study_site) }}" required maxlength="150" class="min-h-11 rounded-xl border border-slate-300 px-3">
                                        </label>
                                        <label class="grid gap-1 text-sm font-medium text-slate-700">Survey date
                                            <input name="survey_date" type="date" value="{{ old('survey_date', $monitoringSession->survey_date?->toDateString()) }}" class="min-h-11 rounded-xl border border-slate-300 px-3">
                                        </label>
                                        <label class="grid gap-1 text-sm font-medium text-slate-700">Field notes
                                            <textarea name="notes" rows="3" maxlength="2000" class="rounded-xl border border-slate-300 p-3">{{ old('notes', $monitoringSession->notes) }}</textarea>
                                        </label>
                                        @include('monitoring-sessions.sampling-fields', ['samplingForm' => 'edit-'.$monitoringSession->id, 'samplingSurvey' => $monitoringSession])
                                        <button class="w-fit rounded-xl bg-lagoon-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ocean-950">Save survey details</button>
                                    </form>
                                </details>
                            @endcan
                        @endif
                        @if ($completedProcessingJob)
                            <a href="{{ route($reportRoute, $sessionRouteParameters) }}" class="w-fit text-sm font-semibold text-lagoon-700 hover:underline">View monitoring report</a>
                        @endif
                    @endif
                </article>
            </section>
        @endif
    </div>
@endsection
