<?php

namespace App\Http\Controllers;

use App\Actions\InterpretBiodiversity;
use App\Actions\ModelConfidenceThreshold;
use App\Http\Requests\StoreMonitoringSessionRequest;
use App\Http\Requests\UpdateMonitoringSessionRequest;
use App\Models\Activity;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\Video;
use App\Support\FishTrackMediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonitoringSessionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MonitoringSession::class);

        $user = $request->user();
        $videos = $user->videos()->latest()->get();
        $selectedVideoId = $videos->find($request->integer('video_id', strict: true))?->getKey();
        $query = $request->query('q');
        $search = is_string($query) ? Str::limit(trim($query), 150, '') : '';
        $status = $request->query('status');
        $statuses = ['draft', 'queued', 'processing', 'completed', 'failed', 'cancelled'];
        $status = is_string($status) && in_array($status, $statuses, true) ? $status : '';

        $sessions = $user->monitoringSessions()
            ->with('video')
            ->withExists('processingJobs')
            ->when($search !== '', static function (Builder $sessions) use ($search): void {
                $sessions->where(static function (Builder $sessions) use ($search): void {
                    $sessions->whereLike('title', '%'.$search.'%')
                        ->orWhereLike('study_site', '%'.$search.'%')
                        ->orWhereHas('video', static fn (Builder $videos): Builder => $videos->whereLike('original_filename', '%'.$search.'%'));
                });
            })
            ->when($status !== '', static fn (Builder $sessions): Builder => $sessions->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('monitoring-sessions.index', [
            'sessions' => $sessions,
            'videos' => $videos,
            'selectedVideoId' => $selectedVideoId,
            'defaultStudySite' => $user->preferred_study_site,
            'search' => $search,
            'status' => $status,
            'statuses' => $statuses,
        ]);
    }

    public function show(Request $request, MonitoringSession $monitoringSession, InterpretBiodiversity $interpretBiodiversity, ModelConfidenceThreshold $modelConfidenceThreshold): View
    {
        $adminView = $request->routeIs('admin.monitoring.show');

        return $this->renderMonitoringSession(
            request: $request,
            monitoringSession: $monitoringSession,
            interpretBiodiversity: $interpretBiodiversity,
            modelConfidenceThreshold: $modelConfidenceThreshold,
            adminView: $adminView,
            archived: false,
            sessionRoute: $adminView ? 'admin.monitoring.show' : 'monitoring-sessions.show',
            sessionRouteParameters: ['monitoringSession' => $monitoringSession],
            reportRoute: $adminView ? 'admin.monitoring.report' : 'reports.show',
            backUrl: $adminView ? route('admin.monitoring.index') : route('monitoring-sessions.index'),
            backLabel: 'All monitoring sessions',
        );
    }

    public function showArchived(Request $request, MonitoringSession $archivedMonitoringSession, InterpretBiodiversity $interpretBiodiversity, ModelConfidenceThreshold $modelConfidenceThreshold): View
    {
        abort_unless($archivedMonitoringSession->trashed(), 404);

        return $this->renderMonitoringSession(
            request: $request,
            monitoringSession: $archivedMonitoringSession,
            interpretBiodiversity: $interpretBiodiversity,
            modelConfidenceThreshold: $modelConfidenceThreshold,
            adminView: true,
            archived: true,
            sessionRoute: 'admin.monitoring.archived.show',
            sessionRouteParameters: ['archivedMonitoringSession' => $archivedMonitoringSession],
            reportRoute: 'admin.monitoring.archived.report',
            backUrl: route('admin.data.show', $archivedMonitoringSession->video),
            backLabel: 'Back to video',
        );
    }

    /**
     * @param  array<string, mixed>  $sessionRouteParameters
     */
    private function renderMonitoringSession(
        Request $request,
        MonitoringSession $monitoringSession,
        InterpretBiodiversity $interpretBiodiversity,
        ModelConfidenceThreshold $modelConfidenceThreshold,
        bool $adminView,
        bool $archived,
        string $sessionRoute,
        array $sessionRouteParameters,
        string $reportRoute,
        string $backUrl,
        string $backLabel,
    ): View {
        Gate::authorize('view', $monitoringSession);

        $monitoringSession->load(['video', 'user:id,name', 'latestCompletedProcessingJob']);
        $processingJobs = $monitoringSession->processingJobs()->latest('id')->get();
        $activeJob = $processingJobs->first(
            static fn (ProcessingJob $processingJob): bool => in_array($processingJob->status, ['queued', 'processing'], true),
        );
        $showAnalysis = $request->query('tab') === 'analysis';
        $analysisJob = null;
        $analysisStage = null;
        $speciesTracks = collect();
        $scientificInterpretation = null;

        if ($showAnalysis) {
            if ($request->query->has('run')) {
                $analysisJob = $processingJobs->find($request->integer('run'));
                abort_unless($analysisJob instanceof ProcessingJob, 404);
            } else {
                $analysisJob = $activeJob ?? $monitoringSession->latestCompletedProcessingJob ?? $processingJobs->first();
            }

            $analysisStage = $analysisJob?->status;
            if ($analysisStage === 'processing') {
                $analysisStage = match (true) {
                    Storage::disk('local')->exists($analysisJob->cancellationPath()) => 'cancelling',
                    $analysisJob->progress >= ProcessingJob::SavingProgress => 'saving',
                    default => 'processing',
                };
            }

            if ($analysisStage === 'completed') {
                $analysisJob->load(['abundanceResults.fishSpecies', 'biodiversityResult']);
                $analysisJob->loadCount(['fishTracks', 'fishDetections']);
                $speciesTracks = $analysisJob->fishTracks()
                    ->where('is_counted_as_unique', true)
                    ->orderBy('id')
                    ->get(['class_label', 'external_track_id'])
                    ->groupBy('class_label');
                $scientificInterpretation = $interpretBiodiversity->handle($analysisJob);
            }
        }

        return view('monitoring-sessions.show', [
            'monitoringSession' => $monitoringSession,
            'processingJobs' => $processingJobs,
            'activeJob' => $activeJob,
            'analysisJob' => $analysisJob,
            'analysisStage' => $analysisStage,
            'speciesTracks' => $speciesTracks,
            'showAnalysis' => $showAnalysis,
            'scientificInterpretation' => $scientificInterpretation,
            'modelConfidenceThreshold' => $modelConfidenceThreshold->current(),
            'adminView' => $adminView,
            'archived' => $archived,
            'sessionRoute' => $sessionRoute,
            'sessionRouteParameters' => $sessionRouteParameters,
            'reportRoute' => $reportRoute,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    public function store(StoreMonitoringSessionRequest $request): RedirectResponse
    {
        Gate::authorize('create', MonitoringSession::class);

        $monitoringSession = DB::transaction(function () use ($request): MonitoringSession {
            $data = $request->validated();
            $video = Video::query()->where('user_id', $request->user()->getKey())->lockForUpdate()->find($data['video_id']);
            if ($video === null) {
                throw ValidationException::withMessages(['video_id' => 'Select an uploaded video from your video library.']);
            }

            $monitoringSession = $request->user()->monitoringSessions()->create($data);

            Activity::record(Activity::MonitoringSessionCreated, $request->user(), $monitoringSession, [
                'subject_label' => $monitoringSession->title,
            ]);

            return $monitoringSession;
        });

        return to_route('monitoring-sessions.show', $monitoringSession)
            ->with('status', 'Draft session created.');
    }

    public function update(UpdateMonitoringSessionRequest $request, MonitoringSession $monitoringSession): RedirectResponse
    {
        DB::transaction(function () use ($request, $monitoringSession): void {
            $lockedSession = MonitoringSession::query()->lockForUpdate()->findOrFail($monitoringSession->getKey());
            Gate::authorize('update', $lockedSession);

            if ($request->routeIs('admin.monitoring.update') && $lockedSession->processingJobs()->whereIn('status', ['queued', 'processing'])->exists()) {
                throw ValidationException::withMessages(['status' => 'Survey details cannot be changed while analysis is queued or processing.']);
            }

            $lockedSession->update($request->validated());
        });

        $destination = $request->routeIs('admin.monitoring.update')
            ? to_route('admin.monitoring.show', $monitoringSession)
            : to_route('monitoring-sessions.index');

        return $destination->with('status', 'Monitoring session details updated.');
    }

    public function destroy(MonitoringSession $monitoringSession): RedirectResponse
    {
        DB::transaction(function () use ($monitoringSession): void {
            $lockedSession = MonitoringSession::query()->lockForUpdate()->findOrFail($monitoringSession->getKey());
            Gate::authorize('delete', $lockedSession);
            $lockedSession->delete();
        });

        return to_route('monitoring-sessions.index')->with('status', 'Draft monitoring session removed.');
    }

    public function annotatedVideo(ProcessingJob $processingJob, FishTrackMediaStorage $mediaStorage): BinaryFileResponse|RedirectResponse
    {
        $monitoringSession = $processingJob->monitoringSession;

        abort_unless($monitoringSession instanceof MonitoringSession, 404);

        Gate::authorize('view', $monitoringSession);

        $storagePath = $processingJob->annotated_video_path;
        $disk = $mediaStorage->disk();

        abort_unless(is_string($storagePath) && $disk->exists($storagePath), 404);

        $contentType = str_ends_with($storagePath, '.webm') ? 'video/webm' : 'video/mp4';
        if (! $mediaStorage->isLocal()) {
            return redirect()->away($disk->temporaryUrl($storagePath, now()->addMinutes(10), [
                'ResponseContentType' => $contentType,
                'ResponseContentDisposition' => 'inline',
                'ResponseCacheControl' => 'private, no-store, max-age=0',
            ]))->header('Cache-Control', 'private, no-store');
        }

        $response = response()->file($disk->path($storagePath), [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setPrivate();
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
