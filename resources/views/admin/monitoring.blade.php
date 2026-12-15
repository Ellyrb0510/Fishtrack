@extends('layouts.app')

@section('title', 'Monitoring records')
@section('page-heading', 'Administration')

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-2">
            <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Monitoring records</h2>
            <p class="text-sm leading-6 text-slate-600">Review survey details, processing history, and reports.</p>
        </header>

        <dl class="grid gap-3 sm:grid-cols-3" aria-label="Monitoring records summary">
            @foreach ([
                ['Total monitoring sessions', number_format($totalMonitoringSessions), 'surveys'],
                ['Completed sessions', number_format($completedSessionCount), 'report'],
                ['Failed analyses', number_format($failedAnalysisCount), 'engine'],
            ] as [$label, $value, $icon])
                @include('admin.metric-card')
            @endforeach
        </dl>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="survey-records-heading">
            <header class="flex items-center gap-3 border-b border-slate-100 px-4 py-4 sm:px-6">
                @include('admin.card-icon', ['icon' => 'surveys'])
                <div>
                    <h2 id="survey-records-heading" class="text-base font-semibold text-slate-900">Survey records</h2>
                    <p class="text-xs leading-5 text-slate-600">{{ number_format($sessions->total()) }} matching {{ Str::plural('record', $sessions->total()) }}</p>
                </div>
            </header>

            <form method="GET" action="{{ route('admin.monitoring.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(10rem,0.75fr)_auto_auto] lg:items-end sm:p-5">
                <label class="grid min-w-48 flex-1 gap-1 text-sm font-medium text-slate-700">Search sessions
                    <input type="search" name="q" value="{{ $search }}" maxlength="150" placeholder="Session, site, or owner" class="min-h-11 min-w-0 rounded-xl border border-slate-300 px-3">
                </label>
                <label class="grid min-w-0 gap-1 text-sm font-medium text-slate-700">Status
                    <select name="status" class="min-h-11 min-w-0 rounded-xl border border-slate-300 bg-white px-3">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $value)
                            <option value="{{ $value }}" @selected($status === $value)>{{ Str::headline($value) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex min-h-11 items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="reports" value="1" @checked($reportsOnly) class="size-4 accent-teal-700"> With reports
                </label>
                <button type="submit" class="min-h-11 rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-ocean-950">Apply filters</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full table-fixed text-left text-sm md:table-auto">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-3 py-3 font-semibold sm:px-5">Session</th>
                            <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell">Owner</th>
                            <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell">Status</th>
                            <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell">Runs</th>
                            <th scope="col" class="w-28 px-3 py-3 text-right font-semibold sm:w-36 sm:px-5 md:w-auto">Report</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($sessions as $survey)
                            @php($statusLabel = Str::headline($survey->status))
                            @php($statusTone = match ($survey->status) {
                                'completed' => 'bg-teal-50 text-teal-900',
                                'failed' => 'bg-amber-50 text-amber-900',
                                default => 'bg-slate-100 text-slate-700',
                            })
                            <tr>
                                <th scope="row" class="px-3 py-4 wrap-anywhere sm:px-5">
                                    <a href="{{ route('admin.monitoring.show', $survey) }}" class="font-semibold text-lagoon-700 hover:underline">{{ $survey->title }}</a>
                                    <p class="mt-1 text-xs font-normal text-slate-500">{{ $survey->study_site }} · {{ $survey->video->original_filename }}</p>
                                    <p class="mt-1 text-xs font-normal text-slate-600 md:hidden">{{ $survey->user->name }} · {{ $statusLabel }} · {{ $survey->processing_jobs_count }} {{ Str::plural('run', $survey->processing_jobs_count) }}</p>
                                </th>
                                <td class="hidden px-5 py-4 wrap-anywhere text-slate-700 md:table-cell">{{ $survey->user->name }}</td>
                                <td class="hidden px-5 py-4 md:table-cell"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusTone }}">{{ $statusLabel }}</span></td>
                                <td class="hidden px-5 py-4 tabular-nums text-slate-700 md:table-cell">{{ $survey->processing_jobs_count }}</td>
                                <td class="px-3 py-4 text-right align-top sm:px-5 md:align-middle">
                                    @if ($survey->latestCompletedProcessingJob)
                                        <a href="{{ route('admin.monitoring.report', $survey) }}" aria-label="View report for {{ $survey->title }}" class="inline-flex min-h-11 items-center rounded-lg px-2 text-xs font-semibold whitespace-nowrap text-lagoon-700 hover:underline focus-visible:outline-2 focus-visible:outline-lagoon-700 sm:text-sm md:min-h-0 md:px-0">View report</a>
                                    @else
                                        <span class="text-slate-500">Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center">
                                    @if ($totalMonitoringSessions === 0)
                                        <p class="text-sm font-semibold text-slate-900">No monitoring records yet</p>
                                        <p class="mt-1 text-sm text-slate-600">Monitoring sessions created by researchers will appear here.</p>
                                    @else
                                        <p class="text-sm font-semibold text-slate-900">No matching monitoring records</p>
                                        <p class="mt-1 text-sm text-slate-600">Try adjusting your search or filters.</p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sessions->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $sessions->links() }}</div>
            @endif
        </section>
    </div>
@endsection
