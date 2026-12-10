# API Resources

FishTrack uses Laravel API Resources for consistent JSON response formatting.

- **Resource classes**: All API responses use dedicated Resource classes in `app/Http/Resources/`.
- **Consistent fields**: Each resource exposes a standard set of fields: `id`, `created_at`, `updated_at`, and domain-specific fields.
- **Nested resources**: Use `Resource::collection()` for collections and `new Resource($model)` for single records.
- **Response transformation**: Resources can transform data, calculate derived fields, and format dates/relationships.
- **Avoid raw Eloquent**: Never return raw Eloquent models or `->toArray()` directly in controllers - always go through the Resource.

## Key patterns

- **SiteResource**: Exposes `id`, `name`, `code`, `location`, `area_hectares`, `created_at`, `updated_at`.
- **SpeciesResource**: Exposes `id`, `name`, `scientific_name`, `category`, `conservation_status`, `created_at`, `updated_at`.
- **MonitoringSessionResource**: Includes nested `site` and `species` relationships, count, date, status, and video info.
- **AbundanceResultResource**: Includes `site`, `species`, `count`, `size`, `date`, and computed fields like `density`.

## Example

```php
// Controller
return MonitoringSessionResource::collection($sessions);

// Resource class
public function toArray($request)
{
    return [
        'id' => $this->id,
        'site' => $this->site,
        'species' => $this->species,
        'count' => $this->count,
        'date' => $this->date,
        'status' => $this->status,
        'video_url' => $this->video?->path,
        'created_at' => $this->created_at,
        'updated_at' => $this->updated_at,
    ];
}
```