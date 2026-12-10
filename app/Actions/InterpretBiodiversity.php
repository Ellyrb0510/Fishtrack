<?php

namespace App\Actions;

use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class InterpretBiodiversity
{
    public const RESULT_RELATIONS = ['abundanceResults.fishSpecies', 'biodiversityResult'];

    /**
     * @return array{
     *     classified: int, richness: int, shannon: float|null, shannon_max: float|null, evenness: float|null, unclassified: int,
     *     species: list<array{name: string, count: int, share: float}>,
     *     explanations: array{abundance: string, richness: string, shannon: string, evenness: string},
     *     composition: string, recalculated: bool,
     *     comparison: array{survey: MonitoringSession, changes: array<string, array{previous: string, change: string}>}|null
     * }|null
     */
    public function handle(MonitoringSession $survey, ProcessingJob $run): ?array
    {
        $results = $this->validatedResults($run);

        if ($results === null) {
            return null;
        }

        $richness = $results['richness'];
        $species = $results['species'];
        $equalAbundances = $richness > 1 && $species[0]['count'] === $species[$richness - 1]['count'];

        return [
            ...$results,
            'explanations' => [
                'abundance' => 'Estimated from distinct fish tracks in this recording.',
                'richness' => match ($richness) {
                    0 => 'No target fish species were detected in this monitoring session. This result does not establish the absence of fish from the monitoring site.',
                    1 => 'Only one target fish species was observed.',
                    default => number_format($richness).' target fish species were observed in this recording.',
                },
                'shannon' => match (true) {
                    $richness === 0 => 'Shannon diversity requires at least one classified fish.',
                    $richness === 1 => 'The Shannon Diversity Index is zero because all classified fish belonged to one species.',
                    $equalAbundances => 'Equal estimated counts produced the maximum Shannon value for this richness.',
                    default => 'Unequal counts put this value below the maximum for the number of species observed.',
                },
                'evenness' => match (true) {
                    $richness < 2 => 'Pielou’s Evenness is not applicable. It requires at least two observed target species.',
                    $equalAbundances => 'The observed species had equal estimated counts.',
                    default => 'Estimated counts varied among the observed species.',
                },
            ],
            'composition' => match (true) {
                $richness === 0 => 'Species shares are unavailable because there were no classified fish.',
                $richness === 1 => "{$species[0]['name']} accounted for all estimated classified fish.",
                $equalAbundances => 'The observed species have equal relative abundance.',
                default => $this->describeComposition($species),
            },
            'comparison' => $this->compareWithPreviousSurvey($survey, $run, $results),
        ];
    }

    /**
     * @return array{
     *     classified: int, richness: int, shannon: float|null, shannon_max: float|null, evenness: float|null, unclassified: int,
     *     species: list<array{name: string, count: int, share: float}>, recalculated: bool
     * }|null
     */
    public function validatedResults(?ProcessingJob $run): ?array
    {
        if ($run === null || $run->status !== 'completed' || $run->processing_mode !== 'model') {
            return null;
        }

        $run->loadMissing(self::RESULT_RELATIONS);

        if ($run->abundanceResults->isEmpty()) {
            return null;
        }

        $species = [];
        $unclassified = 0;

        foreach ($run->abundanceResults as $row) {
            $count = filter_var($row->getRawOriginal('estimated_unique_fish'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

            if ($count === false) {
                return null;
            }

            if ($count === 0) {
                continue;
            }

            $fishSpecies = $row->fishSpecies;
            if ($row->is_unclassified || $fishSpecies === null || $fishSpecies->is_unclassified) {
                $unclassified += $count;

                continue;
            }

            $speciesId = $fishSpecies->getKey();
            $species[$speciesId] ??= ['name' => $fishSpecies->name, 'count' => 0];
            $species[$speciesId]['count'] += $count;
        }

        $counts = array_column($species, 'count');
        if (! is_int(array_sum($counts) + $unclassified)) {
            return null;
        }

        $metrics = BiodiversityMetrics::calculate($counts);
        $saved = $run->biodiversityResult;

        if ($saved?->excludes_unclassified
            && ($saved->classified_fish_count !== $metrics['classified'] || $saved->observed_species_richness !== $metrics['richness'])) {
            return null;
        }

        usort($species, static fn (array $first, array $second): int => ($second['count'] <=> $first['count']) ?: strcasecmp($first['name'], $second['name']));
        foreach ($species as &$entry) {
            $entry['share'] = 100.0 * ($entry['count'] / $metrics['classified']);
        }
        unset($entry);

        return [
            ...$metrics,
            'unclassified' => $unclassified,
            'species' => $species,
            'recalculated' => ! $saved?->excludes_unclassified
                || ! $this->matchesStoredIndex($saved->getRawOriginal('shannon_index'), $metrics['shannon'] ?? 0.0)
                || ! $this->matchesStoredIndex($saved->getRawOriginal('species_evenness'), $metrics['evenness']),
        ];
    }

    private function matchesStoredIndex(mixed $stored, ?float $calculated): bool
    {
        if ($calculated === null) {
            return $stored === null;
        }

        return is_numeric($stored) && (float) $stored === round($calculated, 6);
    }

    /**
     * @param  list<array{name: string, count: int, share: float}>  $species
     */
    private function describeComposition(array $species): string
    {
        $leaders = array_filter($species, static fn (array $entry): bool => $entry['count'] === $species[0]['count']);

        $names = Arr::join(array_column($leaders, 'name'), ', ', ' and ');
        $share = number_format($species[0]['share'], 2);

        return count($leaders) === 1
            ? "{$names} contributed the largest share ({$share}%) of the estimated classified fish."
            : "{$names} shared the largest contribution, each accounting for {$share}% of the estimated classified fish.";
    }

    /**
     * @param  array{classified: int, richness: int, shannon: float|null, evenness: float|null, unclassified: int}  $current
     * @return array{survey: MonitoringSession, changes: array<string, array{previous: string, change: string}>}|null
     */
    private function compareWithPreviousSurvey(MonitoringSession $survey, ProcessingJob $run, array $current): ?array
    {
        if (blank($survey->sampling_protocol) || $survey->sampling_effort_seconds < 1
            || $survey->survey_date === null || $run->confidence_threshold === null || $run->model_sha256 === null) {
            return null;
        }

        $countingMethod = $this->countingMethod($run);
        if ($countingMethod === null) {
            return null;
        }

        $date = $survey->survey_date->toDateString();
        $candidates = MonitoringSession::query()
            ->where('user_id', $survey->user_id)
            ->where('study_site', $survey->study_site)
            ->where('sampling_protocol', $survey->sampling_protocol)
            ->where('sampling_effort_seconds', $survey->sampling_effort_seconds)
            ->where('video_id', '!=', $survey->video_id)
            ->where(static fn (Builder $query): Builder => $query->where('survey_date', '<', $date)
                ->orWhere(static fn (Builder $sameDate): Builder => $sameDate->where('survey_date', $date)->where('id', '<', $survey->getKey())))
            ->whereHas('latestCompletedProcessingJob', static fn (Builder $query): Builder => $query
                ->where('confidence_threshold', $run->confidence_threshold)
                ->where('model_sha256', $run->model_sha256))
            ->with('latestCompletedProcessingJob', static fn ($relation) => $relation->with(self::RESULT_RELATIONS))
            ->orderByDesc('survey_date')
            ->orderByDesc('id');

        foreach ($candidates->lazy() as $reference) {
            $previousRun = $reference->latestCompletedProcessingJob;
            if ($previousRun?->confidence_threshold !== $run->confidence_threshold
                || $previousRun->model_sha256 !== $run->model_sha256
                || $this->countingMethod($previousRun) !== $countingMethod) {
                continue;
            }

            $previous = $this->validatedResults($previousRun);
            if ($previous !== null) {
                return [
                    'survey' => $reference,
                    'changes' => [
                        'abundance' => $this->describeChange($previous['classified'] + $previous['unclassified'], $current['classified'] + $current['unclassified'], 0),
                        'richness' => $this->describeChange($previous['richness'], $current['richness'], 0),
                        'shannon' => $this->describeChange($previous['shannon'], $current['shannon'], 3),
                        'evenness' => $this->describeChange($previous['evenness'], $current['evenness'], 3),
                    ],
                ];
            }
        }

        return null;
    }

    private function countingMethod(ProcessingJob $run): ?string
    {
        $version = $run->getRawOriginal('counting_method_version')
            ?? Storage::disk('local')->get($run->countingMethodPath());

        return is_string($version) && preg_match('/\A[a-z0-9-]{1,64}\z/', $version) === 1 ? $version : null;
    }

    /**
     * @return array{previous: string, change: string}
     */
    private function describeChange(int|float|null $previous, int|float|null $current, int $precision): array
    {
        $change = 'Not applicable';
        if ($previous !== null && $current !== null) {
            $delta = $precision === 0
                ? $current - $previous
                : round(round($current, $precision) - round($previous, $precision), $precision);

            $change = match (true) {
                $delta > 0 => 'Higher by '.number_format($delta, $precision),
                $delta < 0 => 'Lower by '.number_format(abs($delta), $precision),
                default => 'Unchanged',
            };
        }

        return [
            'previous' => $previous === null ? 'Not applicable' : number_format($previous, $precision),
            'change' => $change,
        ];
    }
}
