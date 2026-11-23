<?php

namespace App\Models;

use Database\Factories\FishDetectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['processing_job_id', 'fish_track_id', 'fish_species_id', 'class_label', 'frame_number', 'timestamp_seconds', 'confidence', 'bounding_box'])]
class FishDetection extends Model
{
    /** @use HasFactory<FishDetectionFactory> */
    use HasFactory;

    public function processingJob(): BelongsTo
    {
        return $this->belongsTo(ProcessingJob::class);
    }

    public function fishTrack(): BelongsTo
    {
        return $this->belongsTo(FishTrack::class);
    }

    public function fishSpecies(): BelongsTo
    {
        return $this->belongsTo(FishSpecies::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frame_number' => 'integer',
            'timestamp_seconds' => 'decimal:3',
            'confidence' => 'decimal:5',
            'bounding_box' => 'array',
        ];
    }
}
