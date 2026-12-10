<?php

namespace App\Http\Controllers;

use App\Actions\InterpretBiodiversity;
use App\Models\AbundanceResult;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MonitoringSession::class);

        $monitoringSessions = $request->user()->monitoringSessions()
            ->with(['video', 'latestCompletedProcessingJob.biodiversityResult'])
            ->withCount('processingJobs')
            ->latest()
            ->paginate(10);

        return view('reports.index', [
            'monitoringSessions' => $monitoringSessions,
        ]);
    }

    public function show(Request $request, MonitoringSession $monitoringSession, InterpretBiodiversity $interpretBiodiversity): View
    {
        $adminView = $request->routeIs('admin.monitoring.report');

        return $this->renderReport(
            monitoringSession: $monitoringSession,
            interpretBiodiversity: $interpretBiodiversity,
            adminView: $adminView,
            archived: false,
            sessionRoute: $adminView ? 'admin.monitoring.show' : 'monitoring-sessions.show',
            sessionRouteParameters: ['monitoringSession' => $monitoringSession],
            csvUrl: route('reports.csv', $monitoringSession),
            backUrl: $adminView ? route('admin.monitoring.index', ['reports' => 1]) : route('reports.index'),
            backLabel: 'All reports',
        );
    }

    public function showArchived(Request $request, MonitoringSession $archivedMonitoringSession, InterpretBiodiversity $interpretBiodiversity): View
    {
        abort_unless($archivedMonitoringSession->trashed(), 404);

        return $this->renderReport(
            monitoringSession: $archivedMonitoringSession,
            interpretBiodiversity: $interpretBiodiversity,
            adminView: true,
            archived: true,
            sessionRoute: 'admin.monitoring.archived.show',
            sessionRouteParameters: ['archivedMonitoringSession' => $archivedMonitoringSession],
            csvUrl: route('admin.monitoring.archived.csv', ['archivedMonitoringSession' => $archivedMonitoringSession]),
            backUrl: route('admin.data.show', $archivedMonitoringSession->video),
            backLabel: 'Back to video',
        );
    }

    /**
     * @param  array<string, mixed>  $sessionRouteParameters
     */
    private function renderReport(
        MonitoringSession $monitoringSession,
        InterpretBiodiversity $interpretBiodiversity,
        bool $adminView,
        bool $archived,
        string $sessionRoute,
        array $sessionRouteParameters,
        string $csvUrl,
        string $backUrl,
        string $backLabel,
    ): View {
        Gate::authorize('view', $monitoringSession);

        $monitoringSession->load([
            'video',
            'latestCompletedProcessingJob.abundanceResults.fishSpecies',
            'latestCompletedProcessingJob.biodiversityResult',
        ]);

        $processingJob = $monitoringSession->latestCompletedProcessingJob;
        $abundanceResults = $processingJob?->abundanceResults ?? collect();
        $totalEstimatedFish = (int) $abundanceResults->sum('estimated_unique_fish');
        $totalDetectionCount = (int) $abundanceResults->sum('detection_count');

        $abundanceRows = $abundanceResults
            ->sortByDesc('estimated_unique_fish')
            ->values()
            ->map(static function (AbundanceResult $abundanceResult) use ($totalEstimatedFish): array {
                $relativeAbundance = $totalEstimatedFish > 0
                    ? round($abundanceResult->estimated_unique_fish / $totalEstimatedFish * 100, 1)
                    : 0.0;

                return [
                    'class_label' => $abundanceResult->class_label,
                    'species_name' => $abundanceResult->fishSpecies?->name,
                    'is_unclassified' => $abundanceResult->is_unclassified || $abundanceResult->fish_species_id === null,
                    'detection_count' => $abundanceResult->detection_count,
                    'estimated_unique_fish' => $abundanceResult->estimated_unique_fish,
                    'relative_abundance' => $relativeAbundance,
                ];
            });

        return view('reports.show', [
            'monitoringSession' => $monitoringSession,
            'processingJob' => $processingJob,
            'abundanceRows' => $abundanceRows,
            'totalEstimatedFish' => $totalEstimatedFish,
            'totalDetectionCount' => $totalDetectionCount,
            'biodiversity' => $interpretBiodiversity->validatedResults($processingJob),
            'adminView' => $adminView,
            'archived' => $archived,
            'sessionRoute' => $sessionRoute,
            'sessionRouteParameters' => $sessionRouteParameters,
            'csvUrl' => $csvUrl,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    public function exportCsv(MonitoringSession $monitoringSession, InterpretBiodiversity $interpretBiodiversity): StreamedResponse
    {
        return $this->buildCsvResponse($monitoringSession, $interpretBiodiversity);
    }

    public function exportCsvArchived(MonitoringSession $archivedMonitoringSession, InterpretBiodiversity $interpretBiodiversity): StreamedResponse
    {
        abort_unless($archivedMonitoringSession->trashed(), 404);

        return $this->buildCsvResponse($archivedMonitoringSession, $interpretBiodiversity);
    }

    private function buildCsvResponse(MonitoringSession $monitoringSession, InterpretBiodiversity $interpretBiodiversity): StreamedResponse
    {
        Gate::authorize('view', $monitoringSession);

        $monitoringSession->load([
            'video',
            'latestCompletedProcessingJob.abundanceResults.fishSpecies',
            'latestCompletedProcessingJob.biodiversityResult',
        ]);

        $processingJob = $monitoringSession->latestCompletedProcessingJob;

        abort_unless($processingJob instanceof ProcessingJob, 404);

        $reportName = Str::slug($monitoringSession->title) ?: 'monitoring-report';
        $biodiversity = $interpretBiodiversity->validatedResults($processingJob);

        return response()->streamDownload(function () use ($monitoringSession, $processingJob, $biodiversity): void {
            $stream = fopen('php://output', 'w');

            if ($stream === false) {
                return;
            }

            fwrite($stream, "\xEF\xBB\xBF");
            $this->writeCsvRow($stream, [
                'row_type',
                'session_title',
                'study_site',
                'survey_date',
                'source_video',
                'run_completed_at',
                'processing_method',
                'confidence_threshold',
                'class_label',
                'species_name',
                'is_unclassified',
                'detection_count',
                'estimated_unique_fish',
                'relative_abundance_percent',
                'observed_species_richness',
                'classified_fish_count',
                'shannon_index',
                'species_evenness',
                'model_sha256',
                'frames_processed',
                'source_frame_count',
            ]);

            $commonValues = [
                $monitoringSession->title,
                $monitoringSession->study_site,
                $monitoringSession->survey_date?->toDateString() ?? '',
                $monitoringSession->video?->original_filename ?? '',
                $processingJob->completed_at?->toIso8601String() ?? '',
                'YOLO with ByteTrack',
                $processingJob->confidence_threshold === null
                    ? ''
                    : (float) $processingJob->confidence_threshold,
            ];

            $abundanceResults = $processingJob->abundanceResults->sortByDesc('estimated_unique_fish');
            $totalEstimatedFish = (int) $abundanceResults->sum('estimated_unique_fish');

            $this->writeCsvRow($stream, [
                'summary',
                ...$commonValues,
                '',
                '',
                '',
                (int) $abundanceResults->sum('detection_count'),
                $totalEstimatedFish,
                '',
                $biodiversity['richness'] ?? '',
                $biodiversity['classified'] ?? '',
                isset($biodiversity['shannon']) ? round($biodiversity['shannon'], 6) : '',
                isset($biodiversity['evenness']) ? round($biodiversity['evenness'], 6) : '',
                $processingJob->model_sha256 ?? '',
                $processingJob->frames_processed ?? '',
                $processingJob->source_frame_count ?? '',
            ]);

            foreach ($abundanceResults as $abundanceResult) {
                $relativeAbundance = $totalEstimatedFish > 0
                    ? round($abundanceResult->estimated_unique_fish / $totalEstimatedFish * 100, 1)
                    : 0.0;

                $this->writeCsvRow($stream, [
                    'species',
                    ...$commonValues,
                    $abundanceResult->class_label,
                    $abundanceResult->fishSpecies?->name ?? '',
                    ($abundanceResult->is_unclassified || $abundanceResult->fish_species_id === null) ? 'yes' : 'no',
                    $abundanceResult->detection_count,
                    $abundanceResult->estimated_unique_fish,
                    $relativeAbundance,
                    '',
                    '',
                    '',
                    '',
                    $processingJob->model_sha256 ?? '',
                    $processingJob->frames_processed ?? '',
                    $processingJob->source_frame_count ?? '',
                ]);
            }

            fclose($stream);
        }, $reportName.'_fishtrack_report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  resource  $stream
     * @param  array<int, mixed>  $values
     */
    private function writeCsvRow(mixed $stream, array $values): void
    {
        $safeValues = array_map(static function (mixed $value): mixed {
            if (! is_string($value) || preg_match('/^[\x00-\x20]*[=+\-@]/u', $value) !== 1) {
                return $value;
            }

            return "'".$value;
        }, $values);

        fputcsv($stream, $safeValues, ',', '"', '', "\r\n");
    }
}
