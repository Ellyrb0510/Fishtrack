<?php

namespace App\Http\Controllers;

use App\Actions\DetectionModelCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(Request $request, DetectionModelCatalog $modelCatalog): View
    {
        $user = $request->user();
        $photos = config('model-species');
        $modelStatus = $modelCatalog->status();
        $supportedClasses = $modelStatus['load_status'] === 'loaded'
            ? $modelCatalog->classes($modelStatus)->filter(
                static fn (array $modelClass): bool => $modelClass['species'] !== null && ! $modelClass['species']->is_unclassified,
            )
            : collect();

        return view('landing', [
            'accessUrl' => $user
                ? route($user->isAdministrator() ? 'admin.dashboard' : 'dashboard')
                : route('login'),
            'supportedClasses' => $supportedClasses,
            'speciesPhotos' => $photos,
            'previewPhoto' => $photos['blue-barred-parrotfish'],
        ]);
    }
}
