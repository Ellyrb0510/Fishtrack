<?php

namespace App\Http\Controllers;

use App\Actions\ModelConfidenceThreshold;
use App\Http\Requests\UpdateModelConfidenceThresholdRequest;
use App\Http\Requests\UpdateUserSettingsRequest;
use App\Models\FishSpecies;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(ModelConfidenceThreshold $modelConfidenceThreshold): View
    {
        $modelStatus = [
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

            if (is_array($response)) {
                $modelStatus = array_merge($modelStatus, $response);
            }
        } catch (ConnectionException|RequestException $exception) {
            Log::info('FishTrack settings could not reach the Python model service.', [
                'exception' => $exception,
            ]);
        }

        $classNames = is_array($modelStatus['class_names'] ?? null)
            ? collect($modelStatus['class_names'])
                ->filter(static fn (mixed $className): bool => is_array($className)
                    && is_numeric($className['class_id'] ?? null)
                    && is_string($className['name'] ?? null))
                ->sortBy(static fn (array $className): int => (int) $className['class_id'])
                ->values()
            : collect();

        $speciesByModelLabel = $this->activeSpeciesByModelLabel();
        $modelClasses = $classNames->map(static function (array $className) use ($speciesByModelLabel): array {
            $classLabel = trim($className['name']);

            return [
                'class_id' => (int) $className['class_id'],
                'name' => $classLabel,
                'species' => $speciesByModelLabel[mb_strtolower($classLabel)] ?? null,
            ];
        });

        return view('settings.index', [
            'modelStatus' => $modelStatus,
            'modelClasses' => $modelClasses,
            'modelConfidenceThreshold' => $modelConfidenceThreshold->current(),
        ]);
    }

    public function update(UpdateUserSettingsRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return to_route('settings.index')
            ->with('status', 'Your monitoring preferences have been saved.');
    }

    public function updateModelConfidenceThreshold(UpdateModelConfidenceThresholdRequest $request, ModelConfidenceThreshold $modelConfidenceThreshold): RedirectResponse
    {
        $threshold = (string) $request->validated('confidence_threshold');

        if (! $modelConfidenceThreshold->save($threshold)) {
            return to_route('settings.index')->withErrors([
                'confidence_threshold' => 'Apply the model settings database migration before saving the confidence threshold.',
            ]);
        }

        return to_route('settings.index')->with('status', 'The shared confidence threshold was saved.');
    }

    /**
     * @return array<string, FishSpecies>
     */
    private function activeSpeciesByModelLabel(): array
    {
        $speciesByModelLabel = [];
        $speciesCatalog = FishSpecies::query()
            ->where('is_active', true)
            ->get(['name', 'model_class_name', 'scientific_name', 'description', 'is_unclassified']);

        foreach ($speciesCatalog as $species) {
            $modelLabel = trim((string) ($species->model_class_name ?: $species->name));
            $speciesByModelLabel[mb_strtolower($modelLabel)] = $species;
        }

        return $speciesByModelLabel;
    }
}
