@extends('layouts.app')

@section('title', 'Monitoring sessions')
@section('page-heading', 'Monitoring sessions')

@section('content')
    <div class="flex flex-col gap-8">
        <section class="flex flex-col gap-6 rounded-3xl bg-gradient-to-br from-ocean-950 via-cyan-950 to-lagoon-800 px-6 py-7 text-white shadow-xl shadow-cyan-950/10 sm:flex-row sm:items-end sm:justify-between sm:px-8 sm:py-8">
            <div class="flex max-w-2xl flex-col gap-3">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-teal-100">Survey planning</p>
                <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Manage monitoring sessions</h2>
                <p class="text-sm leading-6 text-cyan-50/85">Create a session for an uploaded survey video, then run your trained model and review its detections and tracking results.</p>
            </div>
            <div class="shrink-0 rounded-2xl border border-white/15 bg-white/10 px-4 py-3">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-cyan-100">Your sessions</p>
                <p class="mt-1 text-2xl font-semibold">{{ $sessions->total() }} <span class="text-sm font-medium text-cyan-100">{{ Str::plural('session', $sessions->total()) }}</span></p>
            </div>
        </section>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        <section class="grid gap-6 xl:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)]" aria-label="Session setup and session list">
            <article id="create-session" class="flex scroll-mt-24 flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                <div class="flex flex-col gap-1">
                    <h2 class="text-base font-semibold text-slate-900">Create a session</h2>
                    <p class="text-sm leading-6 text-slate-500">Choose one of your private uploads and add the survey details.</p>
                </div>

                @if ($videos->isEmpty())
                    <div class="flex flex-col items-start gap-3 rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-5">
                        <p class="text-sm leading-6 text-slate-600">Upload a survey video before creating its monitoring session.</p>
                        <a href="{{ route('videos.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-lagoon-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-ocean-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">Open video library</a>
                    </div>
                @else
                    <form action="{{ route('monitoring-sessions.store') }}" method="POST" class="flex flex-col gap-4">
                        @csrf

                        <div class="flex flex-col gap-1.5">
                            <label for="video_id" class="text-xs font-semibold text-slate-700">Survey video</label>
                            <select id="video_id" name="video_id" required class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">
                                <option value="">Choose an uploaded video</option>
                                @foreach ($videos as $video)
                                    <option value="{{ $video->id }}" @selected(old('video_id', $selectedVideoId) == $video->id)>{{ $video->original_filename }}</option>
                                @endforeach
                            </select>
                            @error('video_id')
                                <p class="text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="title" class="text-xs font-semibold text-slate-700">Session name</label>
                            <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="150" placeholder="Example: Bobon reef survey, north transect" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">
                            @error('title')
                                <p class="text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="flex flex-col gap-1.5">
                                <label for="study_site" class="text-xs font-semibold text-slate-700">Survey site</label>
                                <input id="study_site" name="study_site" type="text" value="{{ old('study_site', $defaultStudySite ?: 'Pujada Bay, Barangay Bobon') }}" required maxlength="150" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">
                                @error('study_site')
                                    <p class="text-xs text-rose-700">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="survey_date" class="text-xs font-semibold text-slate-700">Survey date</label>
                                <input id="survey_date" name="survey_date" type="date" value="{{ old('survey_date', now(config('app.survey_timezone'))->toDateString()) }}" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">
                                @error('survey_date')
                                    <p class="text-xs text-rose-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="notes" class="text-xs font-semibold text-slate-700">Notes <span class="font-normal text-slate-400">(optional)</span></label>
                            <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="Add transect, depth, or survey notes" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-lagoon-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-ocean-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">Create draft session</button>
                    </form>
                @endif
            </article>

            <article class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                <div class="flex flex-col gap-1">
                    <h2 class="text-base font-semibold text-slate-900">Session list</h2>
                    <p class="text-sm leading-6 text-slate-500">Drafts can be edited or removed until processing is introduced.</p>
                </div>

                @if ($sessions->isEmpty())
                    <div class="grid min-h-72 place-items-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 py-8 text-center">
                        <div class="flex max-w-sm flex-col items-center gap-3">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-lagoon-700 shadow-sm" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none">
                                    <path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5v-11Z" stroke="currentColor" stroke-width="1.7" />
                                    <path d="M8 8h8m-8 4h8m-8 4h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                </svg>
                            </span>
                            <div class="flex flex-col gap-1">
                                <h3 class="text-sm font-semibold text-slate-800">No sessions created yet</h3>
                                <p class="text-xs leading-5 text-slate-500">Your saved survey details and source videos will appear here.</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col gap-4">
                        @foreach ($sessions as $monitoringSession)
                            <article class="flex flex-col gap-4 rounded-2xl border border-slate-200 p-4 sm:p-5">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <h3 class="break-words text-sm font-semibold text-slate-900"><a href="{{ route('monitoring-sessions.show', $monitoringSession) }}" class="transition hover:text-lagoon-800">{{ $monitoringSession->title }}</a></h3>
                                        <p class="mt-1 text-xs text-slate-500">{{ $monitoringSession->study_site }}@if ($monitoringSession->survey_date) · Surveyed {{ $monitoringSession->survey_date->format('M j, Y') }}@endif</p>
                                        <a href="{{ route('videos.preview', $monitoringSession->video) }}" class="mt-2 inline-flex max-w-full items-center gap-1.5 truncate text-xs font-semibold text-lagoon-700 hover:text-lagoon-800">
                                            <span class="truncate">{{ $monitoringSession->video->original_filename }}</span>
                                            <span aria-hidden="true">↗</span>
                                        </a>
                                    </div>
                                    <span class="inline-flex w-fit shrink-0 items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        {{ ucfirst($monitoringSession->status) }}
                                    </span>
                                </div>

                                @if ($monitoringSession->notes)
                                    <p class="whitespace-pre-line border-t border-slate-100 pt-3 text-xs leading-5 text-slate-600">{{ $monitoringSession->notes }}</p>
                                @endif

                                @can('update', $monitoringSession)
                                    <details class="border-t border-slate-100 pt-3" @if (old('sampling_form') === 'edit-'.$monitoringSession->id) open @endif>
                                        <summary class="w-fit cursor-pointer text-xs font-semibold text-lagoon-700 hover:text-lagoon-800">Edit session details</summary>
                                        <form action="{{ route('monitoring-sessions.update', $monitoringSession) }}" method="POST" class="mt-4 flex flex-col gap-3">
                                            @csrf
                                            @method('PATCH')
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                <input name="title" type="text" value="{{ $monitoringSession->title }}" required maxlength="150" aria-label="Session name" class="min-h-10 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">
                                                <input name="study_site" type="text" value="{{ $monitoringSession->study_site }}" required maxlength="150" aria-label="Survey site" class="min-h-10 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">
                                                <input name="survey_date" type="date" value="{{ $monitoringSession->survey_date?->format('Y-m-d') }}" aria-label="Survey date" class="min-h-10 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">
                                            </div>
                                            <textarea name="notes" rows="2" maxlength="2000" aria-label="Session notes" placeholder="Optional survey notes" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-lagoon-700 focus:ring-2 focus:ring-lagoon-100">{{ $monitoringSession->notes }}</textarea>
                                            @include('monitoring-sessions.sampling-fields', ['samplingForm' => 'edit-'.$monitoringSession->id, 'samplingSurvey' => $monitoringSession])
                                            <button type="submit" class="inline-flex w-fit min-h-9 items-center justify-center rounded-lg bg-lagoon-800 px-3 py-2 text-xs font-semibold text-white transition hover:bg-ocean-950">Save changes</button>
                                        </form>
                                        @can('delete', $monitoringSession)
                                            <form action="{{ route('monitoring-sessions.destroy', $monitoringSession) }}" method="POST" class="mt-3" onsubmit="return confirm('Remove this draft session?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-lg px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">Remove draft</button>
                                            </form>
                                        @endcan
                                    </details>
                                @endcan
                            </article>
                        @endforeach
                    </div>

                    @if ($sessions->hasPages())
                        <div>{{ $sessions->links() }}</div>
                    @endif
                @endif
            </article>
        </section>
    </div>
@endsection
