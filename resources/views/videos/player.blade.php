<div data-video-player class="min-w-0">
    <video class="{{ $playerClass }}" controls playsinline preload="metadata" src="{{ route('videos.preview', $video) }}" data-browser-preview-url="{{ route('videos.prepare-preview', $video) }}" aria-label="{{ $playerLabel }}"></video>
    <div data-video-player-feedback hidden class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
        <p data-video-player-status role="status"></p>
        <button type="button" data-video-player-retry hidden class="font-semibold text-lagoon-700 hover:underline">Retry preview</button>
        <a href="{{ route('videos.preview', $video) }}" download="{{ $video->original_filename }}" class="font-semibold text-lagoon-700 hover:underline">Download original</a>
    </div>
</div>
