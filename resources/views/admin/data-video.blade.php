@extends('layouts.app')

@section('title', 'Upload record')
@section('page-heading', 'Administration')

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-2">
            <a href="{{ route('admin.data.index') }}" class="w-fit text-sm font-semibold text-lagoon-700 hover:underline">Back to uploaded footage</a>
            <h2 class="text-2xl font-semibold tracking-tight wrap-anywhere text-slate-950">{{ $video->original_filename }}</h2>
        </header>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2 xl:items-start">
            <section class="flex min-w-0 flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6" aria-labelledby="upload-heading">
                <h2 id="upload-heading" class="flex items-center gap-3 text-base font-semibold text-slate-900">
                    @include('admin.card-icon', ['icon' => 'video'])
                    Original upload
                </h2>

                <dl class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 text-sm">
                    <div class="min-w-0 wrap-anywhere"><dt class="text-xs text-slate-600">Owner</dt><dd class="font-medium text-slate-800">{{ $video->user->name }}</dd></div>
                    <div><dt class="text-xs text-slate-600">Size</dt><dd class="font-medium text-slate-800">{{ \Illuminate\Support\Number::fileSize($video->file_size, maxPrecision: 1) }}</dd></div>
                    <div><dt class="text-xs text-slate-600">Uploaded</dt><dd class="font-medium text-slate-800">{{ $video->created_at?->timezone('Asia/Manila')->format('M j, Y') ?? 'Unavailable' }}</dd></div>
                    <div><dt class="text-xs text-slate-600">Processing status</dt><dd class="font-medium text-slate-800">{{ Str::headline($video->processing_status) }}</dd></div>
                </dl>

                @if ($originalAvailable)
                    @include('videos.player', [
                        'playerClass' => 'aspect-video max-h-80 w-full rounded-xl bg-slate-950 object-contain',
                        'playerLabel' => 'Preview '.$video->original_filename,
                    ])
                    <a href="{{ route('admin.data.download', $video) }}" class="inline-flex min-h-11 w-fit items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-lagoon-700 hover:bg-lagoon-50 focus-visible:outline-2 focus-visible:outline-lagoon-700">Download original</a>
                @else
                    <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">The original file is unavailable in storage. Existing survey records and reports remain accessible.</p>
                @endif
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="linked-surveys-heading">
                <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-4 sm:px-6">
                    @include('admin.card-icon', ['icon' => 'surveys'])
                    <div>
                        <h2 id="linked-surveys-heading" class="text-base font-semibold text-slate-900">Linked surveys and reports</h2>
                        <p class="text-xs leading-5 text-slate-600">{{ number_format($sessions->total()) }} {{ Str::plural('survey', $sessions->total()) }}</p>
                    </div>
                </div>

                @if ($sessions->isNotEmpty())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($sessions as $session)
                            @php
                                $sessionRoute = $session->trashed() ? 'admin.monitoring.archived.show' : 'admin.monitoring.show';
                                $reportRoute = $session->trashed() ? 'admin.monitoring.archived.report' : 'admin.monitoring.report';
                            @endphp
                            <li class="flex flex-col gap-2 px-4 py-4 sm:px-6">
                                <div class="min-w-0 wrap-anywhere">
                                    <p class="text-sm font-semibold text-slate-900">{{ $session->title }}</p>
                                    <p class="mt-1 text-xs leading-5 text-slate-600">{{ $session->study_site }} · {{ Str::headline($session->status) }}{{ $session->trashed() ? ' · Archived' : '' }} · {{ $session->processing_jobs_count }} {{ Str::plural('run', $session->processing_jobs_count) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                    <a href="{{ route($sessionRoute, $session) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-lagoon-700 hover:underline">Open survey</a>
                                    @if ($session->latestCompletedProcessingJob)
                                        <a href="{{ route($reportRoute, $session) }}" class="inline-flex min-h-11 items-center rounded-lg bg-lagoon-50 px-3 text-sm font-semibold text-lagoon-800 hover:bg-lagoon-100">View report</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-4 py-8 text-sm text-slate-600 sm:px-6">{{ $sessions->total() > 0 ? 'No surveys on this page.' : ($video->retained_monitoring_sessions_exists ? 'Archived survey data is retained for this upload.' : 'No surveys are linked to this upload yet.') }}</p>
                @endif

                @if ($sessions->hasPages())
                    <div class="border-t border-slate-100 px-4 py-4 sm:px-6">{{ $sessions->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
