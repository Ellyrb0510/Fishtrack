@extends('layouts.app')

@section('title', 'Admin overview')
@section('page-heading', 'Admin overview')

@section('content')
    <div class="flex flex-col gap-6">
        <section class="relative isolate overflow-hidden rounded-3xl bg-ocean-950 px-5 py-6 text-white shadow-sm sm:px-8" aria-labelledby="admin-overview-heading">
            <img src="{{ asset('dash-banner.png') }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover sm:object-right">
            <div class="pointer-events-none absolute inset-0 bg-linear-to-r from-ocean-950/95 via-ocean-950/80 to-ocean-950/60 lg:to-ocean-950/25" aria-hidden="true"></div>
            <div class="relative flex max-w-xl flex-col gap-2">
                <h2 id="admin-overview-heading" class="text-2xl font-semibold tracking-tight sm:text-3xl">Manage FishTrack</h2>
                <p class="max-w-md text-sm leading-6 text-cyan-50/90">Manage account access and oversee survey activity across the Pujada Bay monitoring workspace.</p>
            </div>
        </section>

        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="All-account summary">
            @foreach ([
                ['Total users', number_format($totalUsers), null],
                ['Monitoring sessions', number_format($monitoringSessionCount), null],
                ['Completed analyses', number_format($completedAnalysisCount), null],
                ['Total data size', \Illuminate\Support\Number::fileSize($originalBytes, maxPrecision: 1), 'Original video uploads'],
            ] as [$label, $value, $detail])
                <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <dt class="text-sm font-medium text-slate-600">{{ $label }}</dt>
                    <dd class="mt-2 text-2xl font-semibold tracking-tight wrap-anywhere text-slate-950 tabular-nums sm:text-3xl">{{ $value }}</dd>
                    @if ($detail)
                        <dd class="mt-1 text-xs text-slate-600">{{ $detail }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>

        <section class="flex flex-col gap-3" aria-labelledby="admin-tools-heading">
            <h2 id="admin-tools-heading" class="text-xl font-semibold tracking-tight text-slate-950">Administration tools</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ([
                    ['Manage users', 'Create accounts, assign roles, and manage access.', route('admin.users.index')],
                    ['Monitoring records', 'Review surveys and completed reports across accounts.', route('admin.monitoring.index')],
                    ['Video library', 'Find uploads and open their survey records and reports.', route('admin.data.index')],
                    ['Detection engine', 'Set the shared YOLO confidence threshold for new analyses.', route('settings.index').'#model-settings'],
                ] as [$label, $description, $destination])
                    <a href="{{ $destination }}" class="flex flex-col gap-1 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-lagoon-200 hover:bg-lagoon-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                        <span class="font-semibold text-lagoon-800">{{ $label }}</span>
                        <span class="text-sm leading-6 text-slate-600">{{ $description }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
@endsection
