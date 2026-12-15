@extends('layouts.app')

@section('title', 'Admin overview')
@section('page-heading', 'Administration')

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-2">
            <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Admin overview</h2>
            <p class="text-sm leading-6 text-slate-600">Oversee account access and monitoring activity.</p>
        </header>

        <section class="relative isolate overflow-hidden rounded-3xl bg-ocean-950 px-5 py-6 text-white shadow-sm sm:px-8" aria-labelledby="admin-overview-heading">
            <img src="{{ asset('dash-banner.png') }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover sm:object-right">
            <div class="pointer-events-none absolute inset-0 bg-linear-to-r from-ocean-950/95 via-ocean-950/80 to-ocean-950/60 lg:to-ocean-950/25" aria-hidden="true"></div>
            <div class="relative flex max-w-xl flex-col gap-2">
                <h2 id="admin-overview-heading" class="flex items-center gap-3 text-2xl font-semibold tracking-tight sm:text-3xl">
                    @include('admin.card-icon', ['icon' => 'shield'])
                    Manage FishTrack
                </h2>
                <p class="max-w-md text-sm leading-6 text-cyan-50/90">Manage account access and oversee survey activity across the Pujada Bay monitoring workspace.</p>
            </div>
        </section>

        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="All-account summary">
            @foreach ([
                ['Total users', number_format($totalUsers), 'users', null],
                ['Monitoring sessions', number_format($monitoringSessionCount), 'surveys', null],
                ['Completed analyses', number_format($completedAnalysisCount), 'report', null],
                ['Total data size', \Illuminate\Support\Number::fileSize($originalBytes, maxPrecision: 1), 'storage', 'Original video uploads'],
            ] as [$label, $value, $icon, $detail])
                @include('admin.metric-card')
            @endforeach
        </dl>

        <section class="flex flex-col gap-3" aria-labelledby="admin-panels-heading">
            <div class="flex flex-col gap-1">
                <h2 id="admin-panels-heading" class="text-xl font-semibold tracking-tight text-slate-950">Workspace overview</h2>
                <p class="text-sm text-slate-600">Recent changes and current operating conditions across FishTrack.</p>
            </div>

            <div class="grid gap-3 lg:grid-cols-[minmax(0,1.3fr)_minmax(17rem,0.7fr)]">
                <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="recent-activity-title">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            @include('admin.card-icon', ['icon' => 'surveys'])
                            <div>
                                <h3 id="recent-activity-title" class="font-semibold text-slate-900">Recent Activity</h3>
                                <p class="text-xs text-slate-500">Latest system events</p>
                            </div>
                        </div>
                        <span class="text-xs font-medium text-slate-500">{{ $recentActivities->count() }} of 5</span>
                    </div>

                    @if ($recentActivities->isEmpty())
                        <div class="mt-6 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center">
                            <p class="text-sm font-semibold text-slate-800">No recent activity</p>
                            <p class="mt-1 text-xs leading-5 text-slate-600">System activities will appear here when available.</p>
                        </div>
                    @else
                        <ol class="mt-5 divide-y divide-slate-100">
                            @foreach ($recentActivities as $activity)
                                <li class="flex gap-3 py-3 first:pt-0 last:pb-0">
                                    <span @class([
                                        'mt-1.5 size-2 shrink-0 rounded-full',
                                        'bg-emerald-500' => $activity->indicatorTone() === 'success',
                                        'bg-rose-500' => $activity->indicatorTone() === 'failure',
                                        'bg-slate-400' => $activity->indicatorTone() === 'neutral',
                                        'bg-lagoon-600' => $activity->indicatorTone() === 'activity',
                                    ]) aria-hidden="true"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-slate-900">{{ $activity->summary() }}</p>
                                        @if ($activity->contextLabel())
                                            <p class="mt-0.5 truncate text-xs text-slate-600">{{ $activity->contextLabel() }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-slate-500">
                                            <span>{{ $activity->actor?->name ?? 'System' }}</span>
                                            <span aria-hidden="true"> · </span>
                                            <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time>
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </article>

                @php
                    $engineStatusTone = match ($systemStatus['detectionEngine']) {
                        'Available' => 'success',
                        'Loading' => 'loading',
                        default => 'unavailable',
                    };
                @endphp
                <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="system-status-title">
                    <div class="flex items-center gap-3">
                        @include('admin.card-icon', ['icon' => 'engine'])
                        <div>
                            <h3 id="system-status-title" class="font-semibold text-slate-900">System Status</h3>
                            <p class="text-xs text-slate-500">Current operational information</p>
                        </div>
                    </div>

                    <dl class="mt-5 divide-y divide-slate-100">
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0">
                            <dt class="text-sm text-slate-600">Detection engine</dt>
                            <dd @class([
                                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-800' => $engineStatusTone === 'success',
                                'bg-amber-50 text-amber-800' => $engineStatusTone === 'loading',
                                'bg-slate-100 text-slate-600' => $engineStatusTone === 'unavailable',
                            ])>
                                <span @class([
                                    'size-1.5 rounded-full',
                                    'bg-emerald-500' => $engineStatusTone === 'success',
                                    'bg-amber-500' => $engineStatusTone === 'loading',
                                    'bg-slate-400' => $engineStatusTone === 'unavailable',
                                ]) aria-hidden="true"></span>
                                {{ $systemStatus['detectionEngine'] }}
                            </dd>
                        </div>
                        @foreach ([
                            ['Active detection model', $systemStatus['activeModel'] ?? 'Unavailable'],
                            ['Pending analyses', number_format($systemStatus['pendingAnalyses'])],
                            ['Processing analyses', number_format($systemStatus['processingAnalyses'])],
                            ['Failed analyses', number_format($systemStatus['failedAnalyses'])],
                            ['Original video storage', \Illuminate\Support\Number::fileSize($systemStatus['originalBytes'], maxPrecision: 1)],
                        ] as [$label, $value])
                            <div class="flex items-center justify-between gap-3 py-3 last:pb-0">
                                <dt class="text-sm text-slate-600">{{ $label }}</dt>
                                <dd class="max-w-[55%] truncate text-right text-sm font-semibold text-slate-900" title="{{ $value }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </article>
            </div>
        </section>
    </div>
@endsection
