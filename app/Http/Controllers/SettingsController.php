<?php

namespace App\Http\Controllers;

use App\Actions\DetectionModelCatalog;
use App\Actions\ModelConfidenceThreshold;
use App\Http\Requests\UpdateModelConfidenceThresholdRequest;
use App\Http\Requests\UpdateUserSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(ModelConfidenceThreshold $modelConfidenceThreshold, DetectionModelCatalog $modelCatalog): View
    {
        $modelStatus = $modelCatalog->status();
        $modelClasses = $modelCatalog->classes($modelStatus)->reject(
            static fn (array $modelClass): bool => $modelClass['species']?->is_unclassified
                || strcasecmp($modelClass['name'], 'Unclassified Fish') === 0,
        );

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
}
