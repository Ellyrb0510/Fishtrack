@extends('layouts.app')

@section('title', 'Admin overview')
@section('page-heading', 'Admin overview')

@section('content')
    <div class="flex flex-col gap-6">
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

        <section class="flex flex-col gap-3" aria-labelledby="admin-tools-heading">
            <h2 id="admin-tools-heading" class="text-xl font-semibold tracking-tight text-slate-950">Administration tools</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['Manage users', 'Create accounts, assign roles, and manage access.', route('admin.users.index'), 'users'],
                    ['Monitoring records', 'Review surveys and completed reports across accounts.', route('admin.monitoring.index'), 'surveys'],
                    ['Video library', 'Find uploads and open their survey records and reports.', route('admin.data.index'), 'video'],
                    ['Detection engine', 'Set the shared YOLO confidence threshold for new analyses.', route('settings.index').'#model-settings', 'engine'],
                ] as [$label, $description, $destination, $icon])
                    <a href="{{ $destination }}" class="group flex min-w-0 flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                        <span class="flex items-center justify-between gap-3">
                            @include('admin.card-icon', ['icon' => $icon])
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-4 text-slate-400 group-hover:text-lagoon-700 group-focus-visible:text-lagoon-700">
                                <path d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </span>
                        <span class="flex flex-col gap-1">
                            <span class="font-semibold text-slate-900 group-hover:text-lagoon-800">{{ $label }}</span>
                            <span class="text-sm leading-6 text-slate-600">{{ $description }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
@endsection
