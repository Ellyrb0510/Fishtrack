@extends('layouts.app')

@section('title', 'Reports')
@section('page-heading', 'Reports')

@section('content')
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-8">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">Monitoring results</p>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Reports</h2>
                <p class="max-w-2xl text-sm leading-6 text-slate-600">Review completed model runs by survey session. Reports use tracked fish estimates and biodiversity indicators from your stored results.</p>
            </div>
            <a href="{{ route('monitoring-sessions.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                Manage sessions
            </a>
        </header>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.02]" aria-labelledby="reports-list-heading">
            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="reports-list-heading" class="text-sm font-semibold text-slate-900">Survey reports</h2>
                <p class="text-xs leading-5 text-slate-500">Each report is private to the account that owns its monitoring session.</p>
            </div>

            @if ($monitoringSessions->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($monitoringSessions as $monitoringSession)
                        @php($completedJob = $monitoringSession->latestCompletedProcessingJob)
                        <article class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $monitoringSession->title }}</p>
                                <p class="mt-1 text-xs leading-5 text-slate-500">
                                    {{ $monitoringSession->study_site }}
                                    <span aria-hidden="true">·</span>
                                    {{ $monitoringSession->survey_date?->format('M j, Y') ?? 'Survey date not set' }}
                                </p>
                                <p class="mt-1 truncate text-xs text-slate-500">{{ $monitoringSession->video?->original_filename ?? 'Source video unavailable' }}</p>
                            </div>

                            <div class="flex flex-col gap-3 sm:items-end">
                                @if ($completedJob)
                                    <div class="text-xs text-slate-500">
                                        Completed {{ $completedJob->completed_at?->copy()->setTimezone(config('app.survey_timezone'))->format('M j, Y g:i A P') ?? 'date unavailable' }}
                                    </div>
                                    <a href="{{ route('reports.show', $monitoringSession) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-lagoon-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-lagoon-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                                        View report
                                    </a>
                                @else
                                    <span class="inline-flex w-fit rounded-full bg-amber-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">
                                        {{ $monitoringSession->processing_jobs_count > 0 ? 'No completed run' : 'Not processed' }}
                                    </span>
                                    <a href="{{ route('monitoring-sessions.show', $monitoringSession) }}" class="text-sm font-semibold text-lagoon-700 hover:text-lagoon-800">
                                        Open monitoring session
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $monitoringSessions->links() }}
                </div>
            @else
                <div class="flex flex-col items-center gap-3 px-5 py-12 text-center sm:px-6">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-lagoon-50 text-lagoon-700" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none">
                            <path d="M4 19.5h16M6.5 16V11m5 5V5m5 11V8m4 8v-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <div class="flex flex-col gap-1">
                        <h2 class="text-sm font-semibold text-slate-800">No monitoring reports yet</h2>
                        <p class="max-w-lg text-sm leading-6 text-slate-500">Upload an underwater video, create a monitoring session, and complete a real model run to generate a report.</p>
                    </div>
                    <a href="{{ route('videos.index') }}" class="text-sm font-semibold text-lagoon-700 hover:text-lagoon-800">Open video library</a>
                </div>
            @endif
        </section>
    </div>
@endsection
