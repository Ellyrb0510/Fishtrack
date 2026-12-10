# Biodiversity Metrics

FishTrack tracks biodiversity measurements across monitoring sites and species.

- **Metric types**: Abundance counts, diversity indices, presence/absence data, size measurements.
- **Measurement model**: Uses the `abundance_results` table with `monitoring_session_id`, `count`, `size`, and `notes` columns.
- **ModelConfidenceThreshold**: The application uses a configurable confidence threshold (stored in `model_settings` table) to filter which measurements are surfaced in reports.
- **Eager loading**: Always eager-load `species` and `site` relationships when querying abundance results to avoid N+1 queries.
- **Filtering by site/species**: Use scope methods on the `AbundanceResult` model for common filter combinations.

## Key patterns

- **Abundance counts**: Raw count data stored per session per species. Never store calculated aggregates - compute them on demand.
- **Size measurements**: Optional `size` field for length/weight measurements, stored in millimeters or grams depending on species.
- **Confidence filtering**: Queries should filter by `ModelConfidenceThreshold::current()` when surfacing results in UI.
- **Temporal queries**: Use `whereDate('date', '>=', $start)` and `whereDate('date', '<=', $end)` for date range queries.

## Example

```php
$results = AbundanceResult::with(['species', 'site'])
    ->when($request->has('min_count'), fn($q) => $q->where('count', '>=', $request->min_count))
    ->when($request->has('species_id'), fn($q) => $q->where('species_id', $request->species_id))
    ->orderBy('date', 'desc')
    ->paginate(20);
```