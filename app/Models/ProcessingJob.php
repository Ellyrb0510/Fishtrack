<?php

namespace App\Models;

use Database\Factories\ProcessingJobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['monitoring_session_id', 'processing_mode', 'status', 'progress', 'confidence_threshold', 'model_sha256', 'counting_method_version', 'frames_processed', 'source_frame_count', 'annotated_video_path', 'error_message', 'started_at', 'completed_at'])]
#[Hidden(['annotated_video_path'])]
class ProcessingJob extends Model
{
    public const SavingProgress = 75;

    protected $attributes = [
        'processing_mode' => 'model',
    ];

    /** @use HasFactory<ProcessingJobFactory> */
    use HasFactory;

    public function monitoringSession(): BelongsTo
    {
        return $this->belongsTo(MonitoringSession::class)->withTrashed();
    }

    public function fishTracks(): HasMany
    {
        return $this->hasMany(FishTrack::class);
    }

    public function fishDetections(): HasMany
    {
        return $this->hasMany(FishDetection::class);
    }

    public function abundanceResults(): HasMany
    {
        return $this->hasMany(AbundanceResult::class);
    }

    public function biodiversityResult(): HasOne
    {
        return $this->hasOne(BiodiversityResult::class);
    }

    public function canBeCancelled(): bool
    {
        return $this->processing_mode === 'model'
            && in_array($this->status, ['queued', 'processing'], true);
    }

    public function cancellationPath(): string
    {
        return 'processing/jobs/'.$this->getKey().'/cancel.requested';
    }

    public function storageDirectoryPath(): string
    {
        return 'processing/jobs/'.$this->getKey();
    }

    public function stopPath(): string
    {
        return 'processing/jobs/'.$this->getKey().'/stop.requested';
    }

    public function countingMethodPath(): string
    {
        return 'processing/jobs/'.$this->getKey().'/counting-method.txt';
    }

    /** Finalize cancellation while holding the run's row lock. */
    public function markCancelled(): void
    {
        $this->update([
            'status' => 'cancelled',
            'annotated_video_path' => null,
            'error_message' => null,
            'completed_at' => now(),
        ]);

        $session = $this->monitoringSession;
        $video = $session?->video;
        if ($video instanceof Video) {
            $video->update([
                'processing_status' => $video->monitoringSessions()->whereHas('latestCompletedProcessingJob')->exists()
                    ? 'processed'
                    : 'uploaded',
            ]);
        }
        $session?->update(['status' => 'cancelled']);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'frames_processed' => 'integer',
            'source_frame_count' => 'integer',
            'confidence_threshold' => 'decimal:3',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
