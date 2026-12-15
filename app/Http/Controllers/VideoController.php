<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVideoRequest;
use App\Models\Activity;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\Video;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

class VideoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Video::class);

        $query = $request->query('search');
        $search = is_string($query) ? Str::limit(trim($query), 150, '') : '';
        $user = $request->user();
        $videos = $user->videos()
            ->withExists('retainedMonitoringSessions')
            ->addSelect([
                'latest_monitoring_session_id' => MonitoringSession::query()
                    ->select('monitoring_sessions.id')
                    ->whereColumn('monitoring_sessions.video_id', 'videos.id')
                    ->where('monitoring_sessions.user_id', $user->getKey())
                    ->latest('monitoring_sessions.id')
                    ->limit(1),
            ])
            ->when($search !== '', static function (Builder $videos) use ($search): void {
                $videos->whereLike('original_filename', '%'.$search.'%');
            })
            ->latest()
            ->paginate(8)
            ->withQueryString();

        return view('videos.index', compact('videos', 'search'));
    }

    public function store(StoreVideoRequest $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Video::class);

        $file = $request->file('video');

        if (! $file instanceof UploadedFile) {
            abort(422, 'Choose a video file to upload.');
        }

        $user = $request->user();
        $storagePath = $file->store('videos/'.$user->getKey(), 'local');

        if (! is_string($storagePath)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'The video could not be stored. Please try again.'], 500)
                : back()->withErrors(['video' => 'The video could not be stored. Please try again.']);
        }

        try {
            $video = DB::transaction(function () use ($file, $storagePath, $user): Video {
                $video = $user->videos()->create([
                    'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'storage_path' => $storagePath,
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'file_size' => $file->getSize(),
                    'processing_status' => 'uploaded',
                ]);

                Activity::record(Activity::VideoUploaded, $user, $video, [
                    'subject_label' => $video->original_filename,
                ]);

                return $video;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storagePath);

            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Video uploaded successfully.',
                'video' => [
                    'id' => $video->id,
                    'original_filename' => $video->original_filename,
                    'file_size' => $video->file_size,
                    'processing_status' => $video->processing_status,
                    'preview_url' => route('videos.preview', $video),
                ],
            ], 201);
        }

        return to_route('videos.index')->with('status', 'Video uploaded successfully.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        Gate::authorize('delete', $video);

        $disk = Storage::disk('local');
        $sourcePath = $video->storage_path;
        $pendingPath = $sourcePath.'.deleting';
        $staged = false;
        $processingDirectories = [];

        try {
            $deleted = DB::transaction(function () use ($video, $disk, $sourcePath, $pendingPath, &$staged, &$processingDirectories): bool {
                $lockedVideo = Video::query()->lockForUpdate()->find($video->getKey());
                if ($lockedVideo === null) {
                    return true;
                }

                if ($lockedVideo->retainedMonitoringSessions()->lockForUpdate()->exists()) {
                    return false;
                }

                $processingDirectories = ProcessingJob::query()
                    ->whereIn('monitoring_session_id', $lockedVideo->monitoringSessions()->withTrashed()->select('id'))
                    ->pluck('id')
                    ->map(static fn (int|string $id): string => 'processing/jobs/'.$id)
                    ->all();

                if ($disk->exists($sourcePath) && ! $disk->move($sourcePath, $pendingPath)) {
                    throw new RuntimeException('The uploaded video could not be moved for deletion.');
                }
                $staged = $disk->exists($pendingPath);

                if (! $lockedVideo->delete()) {
                    throw new RuntimeException('The uploaded video record could not be deleted.');
                }

                return true;
            });
        } catch (Throwable $exception) {
            if ($staged && ! $disk->move($pendingPath, $sourcePath)) {
                report(new RuntimeException('Could not restore a video after its deletion failed.', previous: $exception));
            }
            report($exception);

            return to_route('videos.index')->withErrors(['video' => 'The video could not be deleted. Please try again.']);
        }

        if (! $deleted) {
            return to_route('videos.index')->withErrors(['video' => 'This video is linked to a monitoring session.']);
        }

        $filesToDelete = [$pendingPath, $sourcePath.'.browser.webm', $sourcePath.'.converting.webm'];
        foreach ($processingDirectories as $directory) {
            $filesToDelete = [...$filesToDelete, ...$disk->allFiles($directory)];
        }

        if (! $disk->delete($filesToDelete)) {
            report(new RuntimeException('Could not clear all files after removing video '.$video->getKey().'.'));

            return to_route('videos.index')->withErrors(['video' => 'The video was removed from the library. Some files could not be cleared from storage.']);
        }

        return to_route('videos.index')->with('status', 'Video deleted.');
    }

    public function preparePreview(Video $video): JsonResponse
    {
        Gate::authorize('view', $video);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($video->storage_path), 404);

        if ($disk->exists($video->storage_path.'.browser.webm')) {
            return response()->json([
                'status' => 'ready',
                'url' => route('videos.preview', ['video' => $video, 'variant' => 'browser']),
            ]);
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.fishtrack_python.url'), '/'))
                ->connectTimeout(2)
                ->timeout(4)
                ->post('/video-preview', ['video_path' => $video->storage_path]);
        } catch (ConnectionException) {
            return response()->json(['status' => 'failed'], 503);
        }

        if ($response->successful()) {
            $status = $response->json('status');
            if ($status === 'ready' && $disk->exists($video->storage_path.'.browser.webm')) {
                return response()->json([
                    'status' => 'ready',
                    'url' => route('videos.preview', ['video' => $video, 'variant' => 'browser']),
                ]);
            }
            if (in_array($status, ['preparing', 'ready', 'busy'], true)) {
                return response()->json([
                    'status' => $status === 'busy' ? 'busy' : 'preparing',
                    'retry_after_seconds' => $status === 'busy' ? 5 : 2,
                ], 202);
            }
        }

        return response()->json(['status' => 'failed'], 422);
    }

    public function preview(Request $request, Video $video): BinaryFileResponse
    {
        Gate::authorize('view', $video);

        $disk = Storage::disk('local');
        $browserVariant = $request->query('variant') === 'browser';
        $path = $video->storage_path.($browserVariant ? '.browser.webm' : '');

        abort_unless($disk->exists($path), 404);

        $response = response()->file($disk->path($path), [
            'Content-Type' => $browserVariant ? 'video/webm' : $video->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setPrivate();
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
