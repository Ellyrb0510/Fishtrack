@extends('layouts.app')

@section('title', 'Monitoring records')
@section('page-heading', 'Administration')

@section('content')
    <div class="flex flex-col gap-6">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="monitoring-records-heading">
            <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-4 sm:p-5">
                <div class="flex items-center gap-3">
                    @include('admin.card-icon', ['icon' => 'surveys'])
                    <div>
                        <h2 id="monitoring-records-heading" class="text-xl font-semibold tracking-tight text-slate-950">Monitoring records</h2>
                        <p class="mt-1 text-sm text-slate-600">Review survey details, processing history, and reports across accounts.</p>
                    </div>
                </div>
                <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Manage users</a>
            </header>
            <form method="GET" action="{{ route('admin.monitoring.index') }}" class="flex flex-wrap items-end gap-4 border-b border-slate-200 p-4 sm:p-5">
                <label class="grid min-w-48 flex-1 gap-1 text-sm font-medium text-slate-700">Search sessions
                    <input type="search" name="q" value="{{ $search }}" maxlength="150" placeholder="Session, site, or owner" class="min-h-11 rounded-xl border border-slate-300 px-3">
                </label>
                <label class="grid gap-1 text-sm font-medium text-slate-700">Status
                    <select name="status" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $value)
                            <option value="{{ $value }}" @selected($status === $value)>{{ Str::headline($value) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex min-h-11 items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="reports" value="1" @checked($reportsOnly) class="size-4 accent-teal-700"> With reports
                </label>
                <button class="min-h-11 rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-ocean-950">Apply filters</button>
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
                            <tr>
                                <th scope="row" class="px-3 py-4 wrap-anywhere sm:px-5">
                                    <a href="{{ route('admin.monitoring.show', $survey) }}" class="font-semibold text-lagoon-700 hover:underline">{{ $survey->title }}</a>
                                    <p class="mt-1 text-xs font-normal text-slate-500">{{ $survey->study_site }} · {{ $survey->video->original_filename }}</p>
                                    <p class="mt-1 text-xs font-normal text-slate-600 md:hidden">{{ $survey->user->name }} · {{ $statusLabel }} · {{ $survey->processing_jobs_count }} {{ Str::plural('run', $survey->processing_jobs_count) }}</p>
                                </th>
                                <td class="hidden px-5 py-4 wrap-anywhere text-slate-700 md:table-cell">{{ $survey->user->name }}</td>
                                <td class="hidden px-5 py-4 text-slate-700 md:table-cell">{{ $statusLabel }}</td>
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
                                <td colspan="2" class="px-5 py-10 text-center text-slate-500 md:hidden">No monitoring sessions match these filters.</td>
                                <td colspan="5" class="hidden px-5 py-10 text-center text-slate-500 md:table-cell">No monitoring sessions match these filters.</td>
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
