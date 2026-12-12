<section id="preview" aria-labelledby="preview-title" class="bg-[#f3f9f8]">
    <div class="reef-shell mx-auto flex max-w-7xl flex-col gap-8 px-5 py-16 sm:px-8 sm:py-24 lg:px-12">
        <div data-landing-reveal class="flex flex-col gap-3">
            <p class="text-xs font-semibold tracking-[0.16em] text-lagoon-800 uppercase">System preview</p>
            <h2 id="preview-title" class="text-3xl leading-tight font-semibold tracking-tight text-[#08252d] sm:text-5xl">See what FishTrack sees.</h2>
            <p class="max-w-2xl text-base leading-7 text-slate-700">FishTrack detected a Blue-barred Parrotfish in this reference photo. The dashboard chart shows the detection from that single image.</p>
        </div>

        <div class="grid gap-5 lg:grid-cols-[1.3fr_1fr]">
            <figure data-landing-reveal class="overflow-hidden rounded-2xl border border-[#dbe9e7] bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4 sm:px-6">
                    <h3 class="text-sm font-semibold text-slate-950">Detection preview</h3>
                    <span class="text-xs font-medium text-lagoon-800">Reference image</span>
                </div>
                <img src="{{ asset('reef-detection-preview.webp') }}" width="896" height="672" alt="FishTrack’s model marked a Blue-barred Parrotfish with a bounding box." loading="lazy" decoding="async" class="aspect-4/3 w-full bg-slate-950 object-cover">
                <figcaption class="grid gap-1 px-5 py-4 sm:px-6">
                    <p class="text-sm font-semibold text-slate-900">Model label · Blue-barred parrotfish</p>
                    <p class="text-xs leading-5 text-slate-600">
                        <a href="{{ $previewPhoto['source_url'] }}" class="underline underline-offset-2 hover:text-lagoon-800">Photo by {{ $previewPhoto['author'] }}</a> ·
                        <a href="{{ $previewPhoto['license_url'] }}" class="underline underline-offset-2 hover:text-lagoon-800">{{ $previewPhoto['license'] }}</a> · Annotated by FishTrack
                    </p>
                </figcaption>
            </figure>

            <div data-landing-reveal class="flex min-w-0 flex-col gap-4 rounded-2xl border border-[#dbe9e7] bg-[#e9f3f1] p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-slate-950">Dashboard · Analytics</p>
                    <span class="text-xs font-medium text-lagoon-800">Public preview</span>
                </div>
                @include('layouts.partials.dashboard-species-distribution', [
                    'speciesDistribution' => collect([['label' => 'Blue-barred Parrotfish', 'count' => 1]]),
                    'chartDescription' => 'Model detections in the reference photo.',
                    'chartLabel' => 'Detections by species in the reference photo',
                    'totalLabel' => 'Detected fish',
                    'showShares' => false,
                ])
                <article class="flex min-w-0 flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <h3 class="text-sm font-semibold text-slate-900">Abundance by session</h3>
                    @include('layouts.partials.survey-column-chart', [
                        'metric' => 'count',
                        'rows' => collect(),
                        'description' => 'Estimated fish counts are available after a survey completes.',
                        'emptyMessage' => 'Sign in to compare your completed surveys.',
                    ])
                </article>
            </div>
        </div>
    </div>
</section>
