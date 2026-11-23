<?php

namespace App\Models;

use Database\Factories\FishTrackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['processing_job_id', 'fish_species_id', 'external_track_id', 'class_label', 'first_frame', 'last_frame', 'detection_count', 'is_counted_as_unique'])]
class FishTrack extends Model
{
    /** @use HasFactory<FishTrackFactory> */
    use HasFactory;

    public function processingJob(): BelongsTo
    {
        return $this->belongsTo(ProcessingJob::class);
    }

    public function fishSpecies(): BelongsTo
    {
        return $this->belongsTo(FishSpecies::class);
    }

    public function fishDetections(): HasMany
    {
        return $this->hasMany(FishDetection::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_frame' => 'integer',
            'last_frame' => 'integer',
            'detection_count' => 'integer',
            'is_counted_as_unique' => 'boolean',
        ];
    }
}
