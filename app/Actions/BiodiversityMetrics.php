<?php

namespace App\Actions;

class BiodiversityMetrics
{
    /**
     * @param  array<int, int>  $speciesCounts  Positive classified fish estimates grouped by species.
     * @return array{classified: int, richness: int, shannon: float|null, shannon_max: float|null, evenness: float|null}
     */
    public static function calculate(array $speciesCounts): array
    {
        $classified = array_sum($speciesCounts);
        $richness = count($speciesCounts);
        $shannonMaximum = $richness > 0 ? log($richness) : null;
        $shannon = $classified > 0 ? 0.0 : null;

        foreach ($speciesCounts as $count) {
            $proportion = $count / $classified;
            $shannon -= $proportion * log($proportion);
        }

        return [
            'classified' => $classified,
            'richness' => $richness,
            'shannon' => $shannon,
            'shannon_max' => $shannonMaximum,
            'evenness' => $richness > 1 ? min(1.0, $shannon / $shannonMaximum) : null,
        ];
    }
}
