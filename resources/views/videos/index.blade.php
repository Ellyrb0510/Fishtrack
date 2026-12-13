@extends('layouts.app')

@section('title', 'Video library')
@section('page-heading', 'Video library')

@section('content')
    <div class="flex flex-col gap-8">
        <section class="flex flex-col gap-3 rounded-3xl bg-linear-to-br from-ocean-950 via-cyan-950 to-lagoon-800 px-5 py-4 text-white shadow-xl shadow-cyan-950/10 sm:flex-row sm:items-end sm:justify-between sm:gap-6 sm:px-8 sm:py-8">
            <div class="flex max-w-2xl flex-col gap-2 sm:gap-3">
                <p class="hidden text-[10px] font-bold uppercase tracking-[0.18em] text-teal-100 sm:block">Video monitoring</p>
                <h2 class="text-xl font-semibold tracking-tight sm:text-3xl">Upload survey footage</h2>
                <p class="text-sm leading-6 text-cyan-50/85">Upload and review underwater footage in your private library.</p>
            </div>
            <div class="shrink-0 self-start rounded-2xl border border-white/15 bg-white/10 px-3 py-1.5 sm:self-auto sm:px-4 sm:py-3">
                <p class="hidden text-[10px] font-bold uppercase tracking-[0.16em] text-cyan-100 sm:block">Your library</p>
                <p class="text-base font-semibold sm:mt-1 sm:text-2xl">{{ $videos->total() }} <span class="text-sm font-medium text-cyan-100">{{ Str::plural('video', $videos->total()) }}</span></p>
            </div>
        </section>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-900">{{ session('status') }}</div>
        @endif

        <section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)]" aria-label="Upload and video library">
            <article class="flex min-w-0 flex-col gap-5 self-start rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                <div class="flex flex-col gap-1">
                    <h2 class="text-base font-semibold text-slate-900">Add a video</h2>
                    <p class="text-sm leading-6 text-slate-500">MP4, MOV, AVI, MKV, or WebM. Maximum file size: 2 GB.</p>
                </div>

                <form action="{{ route('videos.store') }}" method="POST" enctype="multipart/form-data" data-video-upload-form data-index-url="{{ route('videos.index') }}" data-max-bytes="2147483648" class="flex flex-col gap-4">
                    @csrf
                    <div class="flex flex-col gap-4" data-video-selection>
                        <label for="video" class="flex min-h-44 cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-cyan-200 bg-cyan-50/60 px-5 py-7 text-center motion-safe:transition-colors hover:border-cyan-400 hover:bg-cyan-50 active:bg-cyan-100 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-lagoon-700 data-[dragging]:border-lagoon-700 data-[dragging]:bg-lagoon-100" data-video-dropzone>
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-lagoon-700" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none">
                                    <path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14.5v3A2.5 2.5 0 0 0 7.5 20h9a2.5 2.5 0 0 0 2.5-2.5v-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <span class="text-sm font-semibold text-slate-800">Choose a video from your device</span>
                            <input id="video" name="video" type="file" accept=".mp4,.mov,.avi,.mkv,.webm,video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,video/webm" required class="sr-only" data-video-file>
                            <span class="hidden text-xs text-slate-500" data-video-drop-hint>or drag and drop it here</span>
                        </label>

                        <div hidden class="flex min-w-0 flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3" data-video-selected>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 flex-col gap-1">
                                    <p class="wrap-anywhere text-sm font-semibold text-slate-800" data-video-filename></p>
                                    <p class="flex flex-wrap items-center gap-x-2 text-xs text-slate-600">
                                        <span data-video-filesize></span>
                                        <span hidden data-video-duration></span>
                                    </p>
                                </div>
                                <button type="button" aria-label="Remove selected video" class="grid size-11 shrink-0 place-items-center rounded-lg text-slate-600 motion-safe:transition-colors hover:bg-slate-200 active:bg-slate-300 focus-visible:outline-2 focus-visible:outline-lagoon-700 disabled:opacity-50" data-video-remove>
                                    <svg viewBox="0 0 24 24" class="size-4" fill="none" aria-hidden="true">
                                        <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                    </svg>
                                </button>
                            </div>
                            <video class="block aspect-video max-h-56 w-full rounded-lg bg-slate-950 object-contain" controls playsinline preload="metadata" data-video-preview aria-label="Selected video preview"></video>
                            <p hidden role="status" class="rounded-lg bg-white px-3 py-2 text-xs leading-5 text-slate-600" data-video-preview-error>Your browser can’t preview this video. You can still upload it.</p>
                            <div hidden class="flex flex-col gap-2" data-video-progress-wrap>
                                <div class="flex items-center justify-between text-xs font-medium text-slate-600">
                                    <span role="status" data-video-progress-status>Uploading video...</span>
                                    <span data-video-progress-label>0%</span>
                                </div>
                                <progress class="h-2 w-full overflow-hidden rounded-full accent-teal-600" max="100" value="0" data-video-progress aria-label="Upload progress">0%</progress>
                            </div>
                        </div>

                        <div class="flex flex-col items-start gap-2" data-video-actions>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-lagoon-800 px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-sm transition hover:bg-ocean-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700 disabled:cursor-wait disabled:opacity-60" data-video-submit>
                                    Upload video
                                </button>
                                <button type="button" hidden class="min-h-11 rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" data-video-cancel>Cancel upload</button>
                            </div>
                            <p class="text-xs leading-5 text-slate-500" data-video-upload-description>Create a monitoring session for this video to run the trained model.</p>
                        </div>
                    </div>

                    @error('video')
                        <p class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" data-server-error>{{ $message }}</p>
                    @enderror
                    <p class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 empty:sr-only" role="alert" data-video-error></p>
                    <p class="text-sm text-slate-600 empty:sr-only" role="status" data-video-status></p>
                </form>
            </article>

            <article class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-base font-semibold text-slate-900">Upload history</h2>
                        <p class="text-sm leading-6 text-slate-500">Your newest uploads appear first.</p>
                    </div>

                    <form method="GET" action="{{ route('videos.index') }}" role="search" class="flex items-center gap-2">
                        <label for="video-search" class="sr-only">Search videos</label>
                        <div class="relative min-w-0 flex-1">
                            <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" fill="none" aria-hidden="true">
                                <circle cx="10.8" cy="10.8" r="6.3" stroke="currentColor" stroke-width="1.7" />
                                <path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                            <input id="video-search" type="search" name="search" value="{{ $search }}" maxlength="150" placeholder="Search videos" class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-500 focus:border-lagoon-600 focus:ring-2 focus:ring-lagoon-100">
                        </div>
                        <button type="submit" aria-label="Search videos" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                <circle cx="10.8" cy="10.8" r="6.3" stroke="currentColor" stroke-width="1.7" />
                                <path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                        </button>
                    </form>
                </div>

                @if ($videos->isEmpty())
                    <div class="grid min-h-56 place-items-center rounded-xl bg-slate-50 px-5 py-8 text-center">
                        <div class="flex max-w-sm flex-col items-center gap-3">
                            <span class="text-teal-700" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none">
                                    <rect x="3" y="5" width="12.5" height="14" rx="2" stroke="currentColor" stroke-width="1.7" />
                                    <path d="m15.5 10 5-3v10l-5-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <div class="flex flex-col gap-1">
                                <h3 class="text-base font-semibold text-slate-900">{{ $search === '' ? 'No videos yet' : 'No videos found' }}</h3>
                                <p class="text-sm leading-5 text-slate-500">{{ $search === '' ? 'Uploaded videos appear here.' : 'Try a different search term.' }}</p>
                                @if ($search !== '')
                                    <a href="{{ route('videos.index') }}" class="mt-1 text-sm font-semibold text-lagoon-700 hover:text-lagoon-800">Clear search</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col gap-4">
                        @foreach ($videos as $video)
                            @php($sessionId = $video->latest_monitoring_session_id)
                            @php($sessionAction = $sessionId === null ? 'Create session' : 'Open session')
                            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                <div class="flex flex-col gap-3 p-4">
                                    <div class="min-w-0">
                                        <h3 class="wrap-anywhere text-sm font-semibold text-slate-900">{{ $video->original_filename }}</h3>
                                        <p class="mt-1 text-xs text-slate-500">{{ number_format($video->file_size / 1048576, 1) }} MB · Uploaded {{ $video->created_at->diffForHumans() }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex w-fit items-center gap-2 rounded-full bg-cyan-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-cyan-900">
                                            <span class="h-1.5 w-1.5 rounded-full bg-cyan-600"></span>
                                            {{ ucfirst($video->processing_status) }}
                                        </span>
                                        <a href="{{ $sessionId === null ? route('monitoring-sessions.index', ['video_id' => $video->id]).'#create-session' : route('monitoring-sessions.show', $sessionId) }}"
                                            aria-label="{{ $sessionAction }} for {{ $video->original_filename }}"
                                            class="inline-flex min-h-10 items-center rounded-lg px-3 text-xs font-semibold text-lagoon-700 hover:bg-lagoon-50 focus-visible:outline-2 focus-visible:outline-lagoon-700">
                                            {{ $sessionAction }}
                                        </a>
                                        @if ($video->retained_monitoring_sessions_exists)
                                            <span class="text-xs text-slate-500">{{ $sessionId === null ? 'Archived survey data retained' : 'Linked to a survey' }}</span>
                                        @else
                                            <form method="POST" action="{{ route('videos.destroy', $video) }}" data-delete-video-form data-video-name="{{ $video->original_filename }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="min-h-10 rounded-lg px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-rose-700">Delete video</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($videos->hasPages())
                        <div>{{ $videos->links() }}</div>
                    @endif
                @endif
            </article>
        </section>
    </div>

    <dialog id="delete-video-dialog" class="fixed inset-0 m-auto w-11/12 max-w-sm rounded-3xl bg-white shadow-2xl shadow-slate-950/20 backdrop:bg-slate-950/40 backdrop:backdrop-blur-sm" aria-labelledby="delete-video-title" aria-describedby="delete-video-file delete-video-description">
        <form method="dialog" class="flex flex-col gap-5 p-6">
            <div class="flex flex-col gap-2">
                <h2 id="delete-video-title" class="text-lg font-semibold text-slate-900">Delete this video?</h2>
                <p id="delete-video-file" class="wrap-break-word text-sm font-semibold text-slate-800"></p>
                <p id="delete-video-description" class="text-sm leading-6 text-slate-600">This permanently deletes the upload from your Video library.</p>
            </div>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="submit" value="cancel" autofocus class="min-h-11 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" value="delete" class="min-h-11 rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Delete video</button>
            </div>
        </form>
    </dialog>
@endsection
