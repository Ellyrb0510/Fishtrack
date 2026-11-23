<?php

namespace App\Http\Controllers;

use App\Models\AbundanceResult;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\Video;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $showsAllSurveys = $user->isAdministrator();
        $surveys = MonitoringSession::query()->when(! $showsAllSurveys,
            static fn (Builder $query): Builder => $query->whereBelongsTo($user));

        $requestedSurveyId = filter_var($request->query('interpretation_session'), FILTER_VALIDATE_INT);
        if ($requestedSurveyId > 0 && (clone $surveys)->whereKey($requestedSurveyId)->whereHas('latestCompletedProcessingJob')->exists()) {
            return to_route($showsAllSurveys ? 'admin.monitoring.show' : 'monitoring-sessions.show', [
                'monitoringSession' => $requestedSurveyId,
                'tab' => 'analysis',
            ]);
        }

        $latestCompletedRuns = ProcessingJob::query()
            ->selectRaw('max(processing_jobs.id)')
            ->join('monitoring_sessions', 'monitoring_sessions.id', '=', 'processing_jobs.monitoring_session_id')
            ->where('processing_jobs.processing_mode', 'model')
            ->where('processing_jobs.status', 'completed')
            ->whereIn('processing_jobs.monitoring_session_id', (clone $surveys)->select('id'))
            ->groupBy('monitoring_sessions.video_id');

        $abundance = AbundanceResult::query()->whereIn('processing_job_id', $latestCompletedRuns);

        $classifiedAbundance = (clone $abundance)
            ->whereNotNull('fish_species_id')
            ->where('is_unclassified', false)
            ->where('estimated_unique_fish', '>', 0);

        $speciesDistribution = (clone $classifiedAbundance)
            ->select('fish_species_id')
            ->selectRaw('sum(estimated_unique_fish) as fish_count')
            ->groupBy('fish_species_id')
            ->orderByDesc('fish_count')
            ->orderBy('fish_species_id')
            ->limit(10)
            ->with('fishSpecies:id,name')
            ->get()
            ->map(static fn (AbundanceResult $result): array => [
                'label' => $result->fishSpecies->name,
                'count' => (int) $result->fish_count,
            ]);

        $fishTotals = (clone $abundance)->selectRaw(
            'sum(estimated_unique_fish) as total, sum(case when fish_species_id is not null and is_unclassified = ? then estimated_unique_fish else 0 end) as classified',
            [false],
        )->first();
        $classifiedFishCount = (int) $fishTotals->classified;
        $estimatedFishCount = (int) $fishTotals->total;
        $otherClassifiedFish = $classifiedFishCount - $speciesDistribution->sum('count');
        if ($otherClassifiedFish > 0) {
            $speciesDistribution->push(['label' => 'Other identified species', 'count' => $otherClassifiedFish]);
        }

        $completedSurveys = (clone $surveys)
            ->whereHas('latestCompletedProcessingJob', static fn (Builder $query): Builder => $query
                ->whereIn('processing_jobs.id', $latestCompletedRuns))
            ->with(['latestCompletedProcessingJob' => static fn ($relation) => $relation
                ->with('biodiversityResult')
                ->withSum('abundanceResults', 'estimated_unique_fish')])
            ->orderByDesc('survey_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $abundanceBySession = $completedSurveys->reverse()
            ->map(static function (MonitoringSession $session): array {
                $run = $session->latestCompletedProcessingJob;
                $biodiversity = $run->biodiversityResult;

                return [
                    'id' => $session->getKey(),
                    'label' => $session->title,
                    'date' => $session->survey_date?->format('M j, Y'),
                    'count' => (int) $run->abundance_results_sum_estimated_unique_fish,
                    'richness' => $biodiversity?->observed_species_richness,
                    'shannon' => $biodiversity?->classified_fish_count > 0 ? (float) $biodiversity->shannon_index : null,
                    'evenness' => $biodiversity?->species_evenness === null ? null : (float) $biodiversity->species_evenness,
                ];
            });

        return view('dashboard', [
            'showsAllSurveys' => $showsAllSurveys,
            'uploadedVideoCount' => $showsAllSurveys ? Video::query()->count() : $user->videos()->count(),
            'monitoringSessionCount' => (clone $surveys)->count(),
            'recentSessions' => $surveys->with(['video', 'latestProcessingJob'])->latest()->latest('id')->limit(5)->get(),
            'hasResults' => $abundanceBySession->isNotEmpty(),
            'estimatedFishCount' => $estimatedFishCount,
            'identifiedSpeciesCount' => $classifiedAbundance->distinct()->count('fish_species_id'),
            'unclassifiedFishCount' => $estimatedFishCount - $classifiedFishCount,
            'speciesDistribution' => $speciesDistribution,
            'abundanceBySession' => $abundanceBySession,
        ]);
    }
}
