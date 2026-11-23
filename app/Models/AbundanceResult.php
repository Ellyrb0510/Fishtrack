<?php

namespace App\Models;

use Database\Factories\AbundanceResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['processing_job_id', 'fish_species_id', 'class_label', 'detection_count', 'estimated_unique_fish', 'is_unclassified'])]
class AbundanceResult extends Model
{
    /** @use HasFactory<AbundanceResultFactory> */
    use HasFactory;

    public function processingJob(): BelongsTo
    {
        return $this->belongsTo(ProcessingJob::class);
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
            'detection_count' => 'integer',
            'estimated_unique_fish' => 'integer',
            'is_unclassified' => 'boolean',
        ];
    }
}
