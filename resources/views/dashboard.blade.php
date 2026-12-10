@extends('layouts.app')

@section('title', 'Overview')
@section('page-heading', 'Overview')

@section('content')
    @php($sessionListRoute = $showsAllSurveys ? 'admin.monitoring.index' : 'monitoring-sessions.index')
    @php($sessionDetailRoute = $showsAllSurveys ? 'admin.monitoring.show' : 'monitoring-sessions.show')

    <div class="flex flex-col gap-8">
        <section class="relative isolate overflow-hidden rounded-3xl bg-ocean-950 px-5 py-5 text-white shadow-xl shadow-cyan-950/10 sm:px-8 sm:py-6 lg:px-10">
            <img src="{{ asset('dash-banner.png') }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center sm:object-right">
            <div class="pointer-events-none absolute inset-0 bg-linear-to-r from-ocean-950/90 via-ocean-950/75 to-ocean-950/50 lg:from-ocean-950/75 lg:via-ocean-950/40 lg:to-transparent" aria-hidden="true"></div>
            <div class="relative z-10 flex flex-col gap-4 lg:max-w-3xl">
                <div class="flex flex-col gap-2">
                    <h2 class="max-w-2xl text-2xl font-semibold leading-tight tracking-tight sm:text-3xl lg:text-4xl">A clearer view of reef life.</h2>
                    <p class="max-w-2xl text-sm leading-6 text-cyan-50/85 sm:text-base sm:leading-7">
                        Organize underwater surveys and bring fish abundance and biodiversity monitoring for Pujada Bay into one workspace.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-cyan-50/90">
                    <a href="#analytics" class="inline-flex items-center rounded-xl bg-white px-4 py-2.5 font-semibold text-ocean-950 hover:bg-teal-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">View analytics</a>
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-2">
                        <svg viewBox="0 0 20 20" class="h-4 w-4" fill="none" aria-hidden="true">
                            <path d="M16 8.3c0 4.2-6 9.2-6 9.2S4 12.5 4 8.3a6 6 0 1 1 12 0Z" stroke="currentColor" stroke-width="1.5" />
                            <circle cx="10" cy="8" r="2" stroke="currentColor" stroke-width="1.5" />
                        </svg>
                        Artificial coral reefs · Barangay Bobon, Mati City
                    </span>
                </div>
            </div>
        </section>

        <section class="flex flex-col gap-4" aria-labelledby="summary-heading">
            <div class="flex flex-col gap-1">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">{{ $showsAllSurveys ? 'All accounts' : 'Your surveys' }}</p>
                <h2 id="summary-heading" class="text-xl font-semibold tracking-tight text-slate-900">Monitoring summary</h2>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <article class="flex min-h-36 flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.02]">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="max-w-36 text-xs font-semibold leading-5 text-slate-600">Total monitoring sessions</h3>
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-lagoon-50 text-lagoon-700">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <path d="M4 12a8 8 0 1 1 2.4 5.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                <path d="M4 5.5V12h6.5M12 8v4l2.7 1.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                    </div>
                    <div class="flex items-end justify-between gap-2">
                        <span class="text-3xl font-semibold tracking-tight text-slate-900">{{ $monitoringSessionCount }}</span>
                        <a href="{{ route($sessionListRoute) }}" class="text-[10px] font-semibold text-lagoon-700 hover:text-lagoon-800">Manage sessions</a>
                    </div>
                </article>

                <article class="flex min-h-36 flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.02]">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="max-w-36 text-xs font-semibold leading-5 text-slate-600">Uploaded videos</h3>
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-cyan-50 text-cyan-800">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <rect x="3" y="5" width="12.5" height="14" rx="2" stroke="currentColor" stroke-width="1.7" />
                                <path d="m15.5 10 5-3v10l-5-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                    </div>
                    <div class="flex items-end justify-between gap-2">
                        <span class="text-3xl font-semibold tracking-tight text-slate-900">{{ $uploadedVideoCount }}</span>
                        <a href="{{ route('videos.index') }}" class="text-[10px] font-semibold text-lagoon-700 hover:text-lagoon-800">{{ $showsAllSurveys ? 'My video library' : 'Open library' }}</a>
                    </div>
                </article>

                <article class="flex min-h-36 flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.02]">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="max-w-36 text-xs font-semibold leading-5 text-slate-600">Estimated fish abundance</h3>
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-800">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <path d="M3.5 12c2.3-3.2 5.3-4.8 9-4.8 2.5 0 4.7.9 6.6 2.8L22 8v8l-2.9-2a9.4 9.4 0 0 1-6.6 2.8c-3.7 0-6.7-1.6-9-4.8Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                <circle cx="14" cy="10.5" r=".8" fill="currentColor" />
                            </svg>
                        </span>
                    </div>
                    <div class="flex items-end justify-between gap-2">
                        <span class="text-3xl font-semibold tracking-tight text-slate-900">{{ $hasResults ? number_format($estimatedFishCount) : '—' }}</span>
                    </div>
                </article>

                <article class="flex min-h-36 flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.02]">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="max-w-36 text-xs font-semibold leading-5 text-slate-600">Identified species</h3>
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M8 13h2l1.2-2.2L13 15l1.1-2H16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                    </div>
                    <div class="flex items-end justify-between gap-2">
                        <span class="text-3xl font-semibold tracking-tight text-slate-900">{{ $hasResults ? number_format($identifiedSpeciesCount) : '—' }}</span>
                    </div>
                </article>

                <article class="flex min-h-36 flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.02]">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="max-w-36 text-xs font-semibold leading-5 text-slate-600">Unclassified fish</h3>
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-800">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.7" />
                                <path d="M9.8 9.5a2.3 2.3 0 1 1 3.9 1.6c-.9.8-1.7 1.1-1.7 2.4m0 2.8h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </span>
                    </div>
                    <div class="flex items-end justify-between gap-2">
                        <span class="text-3xl font-semibold tracking-tight text-slate-900">{{ $hasResults ? number_format($unclassifiedFishCount) : '—' }}</span>
                    </div>
                </article>
            </div>

            <p class="text-xs leading-5 text-slate-500">Fish estimates count each uploaded video once, using its latest completed model run across all its surveys. The same fish can appear in more than one video.</p>
        </section>

        <section id="analytics" class="flex scroll-mt-24 flex-col gap-5" aria-labelledby="charts-heading">
            <div class="flex flex-col gap-1">
                <h2 id="charts-heading" class="text-xl font-semibold tracking-tight text-slate-900">Analytics</h2>
            </div>

            @if (! $hasResults && $recentSessions->isNotEmpty())
                @php($latestSurvey = $recentSessions->first())
                @php($latestStage = $latestSurvey->latestProcessingJob?->status)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                    <p class="text-sm text-amber-950">
                        @switch($latestStage)
                            @case('failed')
                                The most recent model run failed. Open the session to see what happened.
                                @break
                            @case('queued')
                            @case('processing')
                                A model run is underway. The graphs will show its results once processing finishes.
                                @break
                            @default
                                The graphs will appear after a model run completes.
                        @endswitch
                    </p>
                    <a href="{{ route($sessionDetailRoute, $latestSurvey) }}" class="text-sm font-semibold text-amber-950 underline underline-offset-4">Open session</a>
                </div>
            @endif

            <div class="grid gap-4 xl:grid-cols-2">
                <article class="flex min-w-0 flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h3 class="text-sm font-semibold text-slate-900">Species distribution</h3>
                        <p class="text-xs leading-5 text-slate-500">Each slice is a species’ share of classified fish estimates across completed surveys.</p>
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

                <article data-dashboard-charts class="flex min-w-0 flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <h3 class="text-sm font-semibold text-slate-900">{{ $abundanceBySession->isNotEmpty() ? 'Survey comparison' : 'Abundance by session' }}</h3>
                            <p class="text-xs leading-5 text-slate-500">Up to 10 recent surveys, using one completed run per uploaded video.</p>
                        </div>
                        @if ($abundanceBySession->isNotEmpty())
                            <label data-dashboard-chart-control hidden class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                Measure
                                <select data-dashboard-metric class="max-w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm text-slate-900">
                                    <option value="count">Estimated fish</option>
                                    <option value="richness">Species richness</option>
                                    <option value="shannon">Shannon diversity</option>
                                    <option value="evenness">Species evenness</option>
                                </select>
                            </label>
                        @endif
                    </div>
                    @if ($abundanceBySession->isNotEmpty())
                        @foreach ([
                            'count' => ['Abundance by session', 'Estimated fish per survey, including unclassified fish.'],
                            'richness' => ['Species richness', 'Number of identified species tracked in each survey.'],
                            'shannon' => ['Shannon diversity', 'Shannon Diversity Index calculated from classified fish estimates.'],
                            'evenness' => ['Species evenness', 'Pielou’s evenness where at least two species were tracked.'],
                        ] as $metric => [$title, $description])
                            @include('layouts.partials.survey-column-chart', ['rows' => $abundanceBySession, 'metric' => $metric, 'title' => $title, 'description' => $description])
                        @endforeach
                    @else
                    <div class="grid min-h-56 place-items-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-5 py-8 text-center">
                        <div class="flex max-w-sm flex-col items-center gap-3">
                            <span class="grid h-11 w-11 place-items-center rounded-xl bg-white text-cyan-800 shadow-sm">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                    <path d="M4 18V6m0 12h16M7 15l4-4 3 2 5-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <div class="flex flex-col gap-1">
                                <p class="text-sm font-semibold text-slate-800">No abundance results yet</p>
                                <p class="text-xs leading-5 text-slate-500">Complete a model run to see the fish count for that survey.</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </article>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.02]">
            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-sm font-semibold text-slate-900">Recent monitoring activity</h2>
                <p class="text-xs leading-5 text-slate-500">{{ $showsAllSurveys ? 'Latest survey sessions across all accounts.' : 'Your latest survey sessions and their source videos.' }}</p>
            </div>
            @if ($recentSessions->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($recentSessions as $monitoringSession)
                        <a href="{{ route($sessionDetailRoute, $monitoringSession) }}" class="flex flex-col gap-2 px-5 py-4 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $monitoringSession->title }}</p>
                                <p class="mt-1 truncate text-xs text-slate-500">{{ $monitoringSession->study_site }} · {{ $monitoringSession->video->original_filename }}</p>
                            </div>
                            <span class="inline-flex w-fit shrink-0 items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                {{ Str::headline($monitoringSession->latestProcessingJob?->status ?? $monitoringSession->status) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="flex flex-col items-center gap-3 px-5 py-10 text-center sm:px-6">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-lagoon-50 text-lagoon-700">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" aria-hidden="true">
                            <path d="M3 14c2.2 0 2.2-2 4.4-2s2.2 2 4.4 2 2.2-2 4.4-2 2.2 2 4.4 2M3 18c2.2 0 2.2-2 4.4-2s2.2 2 4.4 2 2.2-2 4.4-2 2.2 2 4.4 2M6 8.5c2.1-2.7 4.2-4 6.3-4s4.2 1.3 6.3 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                    </span>
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-semibold text-slate-800">No monitoring sessions yet</p>
                        <p class="max-w-lg text-sm leading-6 text-slate-500">Create a draft session from one of your uploaded videos.</p>
                    </div>
                    <a href="{{ route('monitoring-sessions.index') }}" class="text-sm font-semibold text-lagoon-700 hover:text-lagoon-800">Manage sessions</a>
                </div>
            @endif
        </section>

        <section class="flex flex-col gap-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between sm:gap-4">
                <div class="flex flex-col gap-1">
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">Workspace</p>
                    <h2 class="text-xl font-semibold tracking-tight text-slate-900">Monitoring tools</h2>
                </div>
                <p class="max-w-xl text-sm leading-6 text-slate-500">Create a session for an uploaded video and analyze it with the AI model.</p>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <a href="{{ route('videos.index') }}" class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] transition hover:border-cyan-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                    <div class="flex items-center justify-between gap-3">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-cyan-50 text-cyan-800">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <rect x="3" y="5" width="12.5" height="14" rx="2" stroke="currentColor" stroke-width="1.7" />
                                <path d="m15.5 10 5-3v10l-5-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-teal-800">Available</span>
                    </div>
                    <div class="flex flex-col gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">Video monitoring</h3>
                        <p class="text-sm leading-6 text-slate-500">Upload underwater footage, preview files, and review your upload history.</p>
                    </div>
                </a>

                <a href="{{ route('monitoring-sessions.index') }}" class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] transition hover:border-teal-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                    <div class="flex items-center justify-between gap-3">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-teal-50 text-teal-800">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <path d="M4 12a8 8 0 1 1 2.4 5.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                <path d="M4 5.5V12h6.5M12 8v4l2.7 1.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-teal-800">Available</span>
                    </div>
                    <div class="flex flex-col gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">Monitoring sessions</h3>
                        <p class="text-sm leading-6 text-slate-500">Create, edit, and manage survey details for your uploaded videos.</p>
                    </div>
                </a>

                <a href="{{ $showsAllSurveys ? route('admin.monitoring.index', ['reports' => 1]) : route('reports.index') }}" class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] transition hover:border-lagoon-200 hover:shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-50 text-emerald-800">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <path d="M4 19.5h16M6.5 16V11m5 5V5m5 11V8m4 8v-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-teal-800">Available</span>
                    </div>
                    <div class="flex flex-col gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">Reports &amp; biodiversity</h3>
                        <p class="text-sm leading-6 text-slate-500">Explore species richness, relative abundance, and diversity indicators.</p>
                    </div>
                </a>
            </div>
        </section>
    </div>
@endsection
