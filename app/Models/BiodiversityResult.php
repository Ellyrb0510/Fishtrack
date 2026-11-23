<?php

namespace App\Models;

use Database\Factories\BiodiversityResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['processing_job_id', 'observed_species_richness', 'classified_fish_count', 'shannon_index', 'species_evenness', 'excludes_unclassified', 'calculated_at'])]
class BiodiversityResult extends Model
{
    /** @use HasFactory<BiodiversityResultFactory> */
    use HasFactory;

    public function processingJob(): BelongsTo
    {
        return $this->belongsTo(ProcessingJob::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'observed_species_richness' => 'integer',
            'classified_fish_count' => 'integer',
            'shannon_index' => 'decimal:6',
            'species_evenness' => 'decimal:6',
            'excludes_unclassified' => 'boolean',
            'calculated_at' => 'datetime',
        ];
    }
}
