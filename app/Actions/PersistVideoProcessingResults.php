<?php

namespace App\Actions;

use App\Models\AbundanceResult;
use App\Models\FishDetection;
use App\Models\FishSpecies;
use App\Models\FishTrack;
use App\Models\ProcessingJob;
use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;

class PersistVideoProcessingResults
{
    /**
     * @param  array<string, mixed>  $result
     *
     * @throws JsonException
     */
    public function handle(ProcessingJob $processingJob, array $result, string $detectionsPath): void
    {
        $this->clearPreviousResults($processingJob);

        $framesProcessed = $result['frames_processed'] ?? null;
        if (! is_int($framesProcessed) || $framesProcessed < 1) {
            throw new RuntimeException('The Python service returned an invalid processed frame count.');
        }

        $expectedDetections = $result['detection_count'] ?? null;
        $tracks = $result['tracks'] ?? null;
        if (! is_int($expectedDetections) || $expectedDetections < 0
            || ! is_array($tracks) || ! array_is_list($tracks)
            || ($result['track_count'] ?? null) !== count($tracks)) {
            throw new RuntimeException('The Python service returned inconsistent detection or track totals.');
        }

        $speciesByLabel = $this->speciesByModelLabel();
        $classSummaries = $this->classSummaries($result['class_names'] ?? [], $speciesByLabel);
        $trackIds = $this->createTracks($processingJob, $tracks, $speciesByLabel, $classSummaries);

        $absoluteDetectionsPath = Storage::disk('local')->path($detectionsPath);
        $detectionsFile = fopen($absoluteDetectionsPath, 'r');

        if ($detectionsFile === false) {
            throw new RuntimeException('The Python service detection file could not be opened.');
        }

        try {
            $savedDetections = $this->createDetections($processingJob, $detectionsFile, $speciesByLabel, $classSummaries, $trackIds, $framesProcessed);
            if ($savedDetections !== $expectedDetections || ! feof($detectionsFile)) {
                throw new RuntimeException('The detection file did not match the count reported by the Python service.');
            }
        } finally {
            fclose($detectionsFile);
        }

        $abundanceRows = [];
        $timestamp = now();

        foreach ($classSummaries as $summary) {
            $abundanceRows[] = [
                'processing_job_id' => $processingJob->getKey(),
                'fish_species_id' => $summary['fish_species_id'],
                'class_label' => $summary['class_label'],
                'detection_count' => $summary['detection_count'],
                'estimated_unique_fish' => $summary['estimated_unique_fish'],
                'is_unclassified' => $summary['is_unclassified'],
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        if ($abundanceRows !== []) {
            AbundanceResult::query()->insert($abundanceRows);
        }

        $this->createBiodiversityResult($processingJob, $classSummaries);
    }

    /**
     * @return array<string, FishSpecies>
     */
    private function speciesByModelLabel(): array
    {
        $speciesByLabel = [];
        $speciesCatalog = FishSpecies::query()
            ->where('is_active', true)
            ->get(['id', 'name', 'model_class_name', 'is_unclassified']);

        foreach ($speciesCatalog as $species) {
            if (is_string($species->model_class_name) && trim($species->model_class_name) !== '') {
                $speciesByLabel[mb_strtolower(trim($species->model_class_name))] = $species;
            }
        }

        foreach ($speciesCatalog as $species) {
            $speciesByLabel[mb_strtolower(trim($species->name))] ??= $species;
        }

        return $speciesByLabel;
    }

    /**
     * @param  array<string, FishSpecies>  $speciesByLabel
     * @return array<string, array{class_label: string, fish_species_id: int|null, is_unclassified: bool, detection_count: int, estimated_unique_fish: int}>
     */
    private function classSummaries(mixed $classNames, array $speciesByLabel): array
    {
        if (! is_array($classNames)) {
            throw new RuntimeException('The Python service returned invalid model classes.');
        }

        $summaries = [];

        foreach ($classNames as $className) {
            if (! is_array($className) || ! is_string($className['name'] ?? null)) {
                throw new RuntimeException('The Python service returned an invalid model class.');
            }

            $label = $this->normalizeClassLabel($className['name']);
            $species = $speciesByLabel[mb_strtolower($label)] ?? null;
            $summaries[$label] = [
                'class_label' => $label,
                'fish_species_id' => $species?->getKey(),
                'is_unclassified' => $this->isUnclassified($label, $species),
                'detection_count' => 0,
                'estimated_unique_fish' => 0,
            ];
        }

        return $summaries;
    }

    /**
     * @param  array<string, FishSpecies>  $speciesByLabel
     * @param  list<mixed>  $tracks
     * @param  array<string, array{class_label: string, fish_species_id: int|null, is_unclassified: bool, detection_count: int, estimated_unique_fish: int}>  $classSummaries
     * @return array<string, int>
     */
    private function createTracks(ProcessingJob $processingJob, array $tracks, array $speciesByLabel, array &$classSummaries): array
    {
        $trackRows = [];
        $timestamp = now();

        foreach ($tracks as $trackData) {
            if (! is_array($trackData)
                || ! is_string($trackData['external_track_id'] ?? null)
                || ! is_string($trackData['class_label'] ?? null)) {
                throw new RuntimeException('The Python service returned an invalid fish track.');
            }

            $externalTrackId = $trackData['external_track_id'];
            $classLabel = $this->normalizeClassLabel($trackData['class_label']);
            $species = $speciesByLabel[mb_strtolower($classLabel)] ?? null;
            $classSummaries[$classLabel] ??= [
                'class_label' => $classLabel,
                'fish_species_id' => $species?->getKey(),
                'is_unclassified' => $this->isUnclassified($classLabel, $species),
                'detection_count' => 0,
                'estimated_unique_fish' => 0,
            ];

            $trackRows[] = [
                'processing_job_id' => $processingJob->getKey(),
                'fish_species_id' => $species?->getKey(),
                'external_track_id' => $externalTrackId,
                'class_label' => $classLabel,
                'first_frame' => (int) ($trackData['first_frame'] ?? 0),
                'last_frame' => (int) ($trackData['last_frame'] ?? 0),
                'detection_count' => (int) ($trackData['detection_count'] ?? 0),
                'is_counted_as_unique' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            $classSummaries[$classLabel]['estimated_unique_fish']++;

            if (count($trackRows) >= 1000) {
                FishTrack::query()->insert($trackRows);
                $trackRows = [];
            }
        }

        if ($trackRows !== []) {
            FishTrack::query()->insert($trackRows);
        }

        return $processingJob->fishTracks()->pluck('id', 'external_track_id')->all();
    }

    /**
     * @param  resource  $detectionsFile
     * @param  array<string, FishSpecies>  $speciesByLabel
     * @param  array<string, array{class_label: string, fish_species_id: int|null, is_unclassified: bool, detection_count: int, estimated_unique_fish: int}>  $classSummaries
     * @param  array<string, int>  $trackIds
     *
     * @throws JsonException
     */
    private function createDetections(
        ProcessingJob $processingJob,
        mixed $detectionsFile,
        array $speciesByLabel,
        array &$classSummaries,
        array $trackIds,
        int $framesProcessed,
    ): int {
        $rows = [];
        $detectionCount = 0;
        $timestamp = now();
        $finiteNumber = static fn (mixed $value): bool => (is_int($value) || is_float($value)) && is_finite((float) $value);

        while (($line = fgets($detectionsFile)) !== false) {
            $detection = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

            if (! is_array($detection) || ! is_string($detection['class_label'] ?? null)) {
                throw new RuntimeException('The Python service returned an invalid detection record.');
            }

            $classLabel = $this->normalizeClassLabel($detection['class_label']);
            $species = $speciesByLabel[mb_strtolower($classLabel)] ?? null;
            $externalTrackId = $detection['external_track_id'] ?? null;
            $boundingBox = $detection['bounding_box'] ?? null;
            $frameNumber = $detection['frame_number'] ?? null;
            $timestampSeconds = $detection['timestamp_seconds'] ?? null;
            $confidence = $detection['confidence'] ?? null;

            if (! is_int($frameNumber) || $frameNumber < 1 || $frameNumber > $framesProcessed
                || ! $finiteNumber($timestampSeconds) || $timestampSeconds < 0
                || ! $finiteNumber($confidence) || $confidence < 0 || $confidence > 1
                || ! is_array($boundingBox) || ! array_is_list($boundingBox) || count($boundingBox) !== 4
                || ! array_all($boundingBox, $finiteNumber)
                || ($externalTrackId !== null && (! is_string($externalTrackId) || ! isset($trackIds[$externalTrackId])))) {
                throw new RuntimeException('The Python service returned an invalid detection record.');
            }

            $classSummaries[$classLabel] ??= [
                'class_label' => $classLabel,
                'fish_species_id' => $species?->getKey(),
                'is_unclassified' => $this->isUnclassified($classLabel, $species),
                'detection_count' => 0,
                'estimated_unique_fish' => 0,
            ];
            $classSummaries[$classLabel]['detection_count']++;
            $detectionCount++;

            $rows[] = [
                'processing_job_id' => $processingJob->getKey(),
                'fish_track_id' => $externalTrackId === null ? null : $trackIds[$externalTrackId],
                'fish_species_id' => $species?->getKey(),
                'class_label' => $classLabel,
                'frame_number' => $frameNumber,
                'timestamp_seconds' => $timestampSeconds,
                'confidence' => $confidence,
                'bounding_box' => json_encode($boundingBox, JSON_THROW_ON_ERROR),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            if (count($rows) >= 1000) {
                FishDetection::query()->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            FishDetection::query()->insert($rows);
        }

        return $detectionCount;
    }

    /**
     * @param  array<string, array{class_label: string, fish_species_id: int|null, is_unclassified: bool, detection_count: int, estimated_unique_fish: int}>  $classSummaries
     */
    private function createBiodiversityResult(ProcessingJob $processingJob, array $classSummaries): void
    {
        $uniqueFishBySpecies = [];

        foreach ($classSummaries as $summary) {
            if ($summary['fish_species_id'] === null || $summary['is_unclassified'] || $summary['estimated_unique_fish'] === 0) {
                continue;
            }

            $speciesId = $summary['fish_species_id'];
            $uniqueFishBySpecies[$speciesId] = ($uniqueFishBySpecies[$speciesId] ?? 0)
                + $summary['estimated_unique_fish'];
        }

        $metrics = BiodiversityMetrics::calculate($uniqueFishBySpecies);

        $processingJob->biodiversityResult()->create([
            'observed_species_richness' => $metrics['richness'],
            'classified_fish_count' => $metrics['classified'],
            'shannon_index' => $metrics['shannon'] ?? 0.0,
            'species_evenness' => $metrics['evenness'],
            'excludes_unclassified' => true,
            'calculated_at' => now(),
        ]);
    }

    private function isUnclassified(string $label, ?FishSpecies $species): bool
    {
        return $species === null || $species->is_unclassified || strcasecmp($label, 'Unclassified Fish') === 0;
    }

    private function normalizeClassLabel(string $label): string
    {
        $normalizedLabel = trim($label);

        if ($normalizedLabel === '' || mb_strlen($normalizedLabel) > 150) {
            throw new RuntimeException('The model returned a class label outside the supported length.');
        }

        return $normalizedLabel;
    }

    private function clearPreviousResults(ProcessingJob $processingJob): void
    {
        $processingJob->fishDetections()->delete();
        $processingJob->fishTracks()->delete();
        $processingJob->abundanceResults()->delete();
        $processingJob->biodiversityResult()->delete();
    }
}
