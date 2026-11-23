<?php

namespace App\Models;

use Database\Factories\MonitoringSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'video_id', 'title', 'study_site', 'survey_date', 'notes', 'status', 'sampling_protocol', 'sampling_effort_seconds'])]
class MonitoringSession extends Model
{
    /** @use HasFactory<MonitoringSessionFactory> */
    use HasFactory, SoftDeletes;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function processingJobs(): HasMany
    {
        return $this->hasMany(ProcessingJob::class);
    }

    public function latestProcessingJob(): HasOne
    {
        return $this->hasOne(ProcessingJob::class)->latestOfMany();
    }

    public function latestCompletedProcessingJob(): HasOne
    {
        return $this->hasOne(ProcessingJob::class)->ofMany(
            ['id' => 'max'],
            static fn (Builder $query): Builder => $query
                ->where('status', 'completed')
                ->where('processing_mode', 'model'),
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'survey_date' => 'date',
            'sampling_effort_seconds' => 'integer',
        ];
    }
}
