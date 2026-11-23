<?php

namespace App\Models;

use Database\Factories\FishSpeciesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'model_class_name', 'scientific_name', 'description', 'is_unclassified', 'is_active'])]
class FishSpecies extends Model
{
    protected $table = 'fish_species';

    /** @use HasFactory<FishSpeciesFactory> */
    use HasFactory;

    public function fishDetections(): HasMany
    {
        return $this->hasMany(FishDetection::class);
    }

    public function fishTracks(): HasMany
    {
        return $this->hasMany(FishTrack::class);
    }

    public function abundanceResults(): HasMany
    {
        return $this->hasMany(AbundanceResult::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_unclassified' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
