@extends('layouts.app')

@section('title', 'Video library')
@section('page-heading', 'Video library')

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-2">
            <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Survey data inventory</h2>
            <p class="text-sm leading-6 text-slate-600">Find uploaded footage and follow it to its surveys and analysis reports across all accounts.</p>
        </header>

        <dl class="grid gap-3 sm:grid-cols-3" aria-label="All-account data summary">
            @foreach ([
                ['Uploaded videos', number_format($uploadCount), 'video'],
                ['Original upload size', \Illuminate\Support\Number::fileSize($originalBytes, maxPrecision: 1), 'storage'],
                ['Completed reports', number_format($reportCount), 'report'],
            ] as [$label, $value, $icon])
                @include('admin.metric-card')
            @endforeach
        </dl>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="uploaded-footage-heading">
            <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-4 sm:px-6">
                @include('admin.card-icon', ['icon' => 'video'])
                <div>
                    <h2 id="uploaded-footage-heading" class="text-base font-semibold text-slate-900">Uploaded footage</h2>
                    @if ($search === '')
                        <p class="text-xs leading-5 text-slate-600">{{ number_format($videos->total()) }} {{ Str::plural('record', $videos->total()) }}</p>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('admin.data.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,0.75fr)_auto] sm:items-end sm:px-6">
                <label class="grid min-w-0 gap-1 text-sm font-medium text-slate-700">Search uploads
                    <input type="search" name="q" value="{{ $search }}" maxlength="150" placeholder="Filename or owner" class="min-h-11 min-w-0 rounded-xl border border-slate-300 px-3">
                </label>
                <label class="grid min-w-0 gap-1 text-sm font-medium text-slate-700">Survey linkage
                    <select name="linkage" class="min-h-11 min-w-0 rounded-xl border border-slate-300 bg-white px-3">
                        <option value="">All uploads</option>
                        <option value="linked" @selected($linkage === 'linked')>With survey data</option>
                        <option value="unlinked" @selected($linkage === 'unlinked')>Without survey data</option>
                    </select>
                </label>
                <button type="submit" class="min-h-11 rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-ocean-950">Apply filters</button>
            </form>

            @if ($videos->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($videos as $video)
                        <li class="flex flex-col gap-3 px-4 py-4 sm:px-6 md:flex-row md:items-center md:justify-between">
                            <div class="min-w-0 wrap-anywhere">
                                <p class="text-sm font-semibold text-slate-900">{{ $video->original_filename }}</p>
                                <p class="mt-1 text-xs leading-5 text-slate-600">{{ $video->user->name }} · {{ \Illuminate\Support\Number::fileSize($video->file_size, maxPrecision: 1) }} · {{ $video->created_at?->timezone('Asia/Manila')->format('M j, Y') ?? 'Upload date unavailable' }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <p class="text-xs font-medium text-slate-600">
                                    @if ($video->monitoring_sessions_count > 0)
                                        {{ $video->monitoring_sessions_count }} {{ Str::plural('survey', $video->monitoring_sessions_count) }} · {{ $video->report_count }} {{ Str::plural('report', $video->report_count) }}
                                        @if ($video->active_survey_count === 0)
                                            · Archived survey data retained
                                        @endif
                                    @else
                                        No linked surveys
                                    @endif
                                </p>
                                <a href="{{ route('admin.data.show', $video) }}" aria-label="Open data record for {{ $video->original_filename }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-lagoon-700 hover:bg-lagoon-50 focus-visible:outline-2 focus-visible:outline-lagoon-700">Open record</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="px-4 py-10 text-center text-sm text-slate-600 sm:px-6">{{ $uploadCount === 0 ? 'No videos have been uploaded yet.' : 'No uploads match these filters.' }}</p>
            @endif

            @if ($videos->hasPages())
                <div class="border-t border-slate-100 px-4 py-4 sm:px-6">{{ $videos->links() }}</div>
            @endif
        </section>
    </div>
@endsection
