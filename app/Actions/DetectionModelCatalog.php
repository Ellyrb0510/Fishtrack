<?php

namespace App\Actions;

use App\Models\FishSpecies;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DetectionModelCatalog
{
    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $defaultStatus = [
            'availability' => 'unknown',
            'load_status' => 'unavailable',
            'model_file' => null,
            'class_names' => [],
            'error' => null,
        ];

        try {
            $response = Http::baseUrl(rtrim((string) config('services.fishtrack_python.url'), '/'))
                ->connectTimeout(2)
                ->timeout(3)
                ->get('/model/status')
                ->throw()
                ->json();

            return is_array($response) ? array_merge($defaultStatus, $response) : $defaultStatus;
        } catch (ConnectionException|RequestException $exception) {
            Log::info('FishTrack could not reach the Python model catalog.', ['exception' => $exception]);

            return $defaultStatus;
        }
    }

    /**
     * @param  array<string, mixed>  $status
     * @return Collection<int, array{class_id: int, name: string, species: FishSpecies|null}>
     */
    public function classes(array $status): Collection
    {
        $classNames = is_array($status['class_names'] ?? null)
            ? collect($status['class_names'])
                ->filter(static fn (mixed $className): bool => is_array($className)
                    && is_numeric($className['class_id'] ?? null)
                    && is_string($className['name'] ?? null))
                ->sortBy(static fn (array $className): int => (int) $className['class_id'])
                ->values()
            : collect();

        $speciesByModelLabel = FishSpecies::query()
            ->where('is_active', true)
            ->get(['name', 'model_class_name', 'scientific_name', 'description', 'is_unclassified'])
            ->keyBy(static fn (FishSpecies $species): string => mb_strtolower(trim($species->model_class_name ?: $species->name)));

        if ($classNames->isEmpty()) {
            if (($status['load_status'] ?? null) !== 'loaded') {
                return collect();
            }

            return $speciesByModelLabel
                ->reject(static fn (FishSpecies $species): bool => $species->is_unclassified)
                ->values()
                ->map(static function (FishSpecies $species, int $index): array {
                    $name = trim($species->model_class_name ?: $species->name);

                    return [
                        'class_id' => $index,
                        'name' => $name,
                        'species' => $species,
                    ];
                });
        }

        return $classNames->map(static function (array $className) use ($speciesByModelLabel): array {
            $classLabel = trim($className['name']);

            return [
                'class_id' => (int) $className['class_id'],
                'name' => $classLabel,
                'species' => $speciesByModelLabel->get(mb_strtolower($classLabel)),
            ];
        });
    }
}
