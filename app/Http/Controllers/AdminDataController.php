<?php

namespace App\Http\Controllers;

use App\Models\MonitoringSession;
use App\Models\Video;
use App\Support\FishTrackMediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

class AdminDataController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->query('q');
        $search = is_string($query) ? Str::limit(trim($query), 150, '') : '';
        $linkage = $request->query('linkage');
        $linkage = in_array($linkage, ['linked', 'unlinked'], true) ? $linkage : '';

        $totals = Video::query()->selectRaw('count(*) as upload_count, coalesce(sum(file_size), 0) as original_bytes')->firstOrFail();

        $query = Video::query()
            ->with('user:id,name')
            ->when($search !== '', static function (Builder $videos) use ($search): void {
                $videos->where(static function (Builder $videos) use ($search): void {
                    $videos->whereLike('original_filename', '%'.$search.'%')
                        ->orWhereHas('user', static fn (Builder $users): Builder => $users->whereLike('name', '%'.$search.'%'));
                });
            })
            ->when($linkage === 'linked', static fn (Builder $videos): Builder => $videos->has('retainedMonitoringSessions'))
            ->when($linkage === 'unlinked', static fn (Builder $videos): Builder => $videos->doesntHave('retainedMonitoringSessions'))
            ->latest('id');
        $videos = ($search === '' ? $query->paginate(12) : $query->simplePaginate(12))->withQueryString();
        $videos->getCollection()->loadCount([
            'monitoringSessions as active_survey_count',
            'retainedMonitoringSessions as monitoring_sessions_count',
            'retainedMonitoringSessions as report_count' => static fn (Builder $sessions): Builder => $sessions->whereHas('latestCompletedProcessingJob'),
        ]);

        return view('admin.data', [
            'videos' => $videos,
            'uploadCount' => (int) $totals->upload_count,
            'originalBytes' => (int) $totals->original_bytes,
            'reportCount' => MonitoringSession::withTrashed()->whereHas('latestCompletedProcessingJob')->count(),
            'search' => $search,
            'linkage' => $linkage,
        ]);
    }

    public function show(Video $video, FishTrackMediaStorage $mediaStorage): View
    {
        Gate::authorize('view', $video);

        $video->load('user:id,name')->loadExists('retainedMonitoringSessions');
        $sessions = $video->retainedMonitoringSessions()
            ->with('latestCompletedProcessingJob:id,monitoring_session_id,completed_at')
            ->withCount('processingJobs')
            ->latest('id')
            ->paginate(10);

        return view('admin.data-video', [
            'video' => $video,
            'sessions' => $sessions,
            'originalAvailable' => $mediaStorage->disk()->exists($video->storage_path),
        ]);
    }

    public function downloadOriginal(Video $video, FishTrackMediaStorage $mediaStorage): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('view', $video);

        $disk = $mediaStorage->disk();
        abort_unless($disk->exists($video->storage_path), 404);

        if (! $mediaStorage->isLocal()) {
            return redirect()->away($disk->temporaryUrl($video->storage_path, now()->addMinutes(10), [
                'ResponseContentType' => $video->mime_type,
                'ResponseContentDisposition' => HeaderUtils::makeDisposition('attachment', $video->original_filename),
                'ResponseCacheControl' => 'private, no-store, max-age=0',
            ]))->header('Cache-Control', 'private, no-store');
        }

        $response = response()->download($disk->path($video->storage_path), $video->original_filename, [
            'Content-Type' => $video->mime_type,
        ]);
        $response->setPrivate();
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
