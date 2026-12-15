<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['actor_id', 'event', 'subject_type', 'subject_id', 'metadata'])]
class Activity extends Model
{
    public const string ResearcherCreated = 'researcher.created';

    public const string ResearcherStatusChanged = 'researcher.status_changed';

    public const string MonitoringSessionCreated = 'monitoring_session.created';

    public const string VideoUploaded = 'video.uploaded';

    public const string AnalysisCompleted = 'analysis.completed';

    public const string AnalysisFailed = 'analysis.failed';

    public const string ConfidenceThresholdUpdated = 'confidence_threshold.updated';

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function record(string $event, ?User $actor = null, ?Model $subject = null, array $metadata = []): self
    {
        return static::query()->create([
            'actor_id' => $actor?->getKey(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
        ]);
    }

    public function summary(): string
    {
        return match ($this->event) {
            self::ResearcherCreated => 'New researcher account created',
            self::ResearcherStatusChanged => ($this->metadata['is_active'] ?? false)
                ? 'Researcher account activated'
                : 'Researcher account deactivated',
            self::MonitoringSessionCreated => 'New monitoring session created',
            self::VideoUploaded => 'Underwater video uploaded',
            self::AnalysisCompleted => 'Analysis completed',
            self::AnalysisFailed => 'Analysis failed',
            self::ConfidenceThresholdUpdated => 'Detection confidence threshold updated',
            default => 'System activity recorded',
        };
    }

    public function contextLabel(): ?string
    {
        $label = $this->metadata['subject_label'] ?? null;

        if (is_string($label) && $label !== '') {
            return $label;
        }

        if ($this->event === self::ConfidenceThresholdUpdated) {
            $previous = $this->metadata['previous_threshold'] ?? null;
            $current = $this->metadata['current_threshold'] ?? null;

            if (is_string($previous) && is_string($current)) {
                return $previous.' -> '.$current;
            }
        }

        return null;
    }

    public function indicatorTone(): string
    {
        return match ($this->event) {
            self::AnalysisFailed => 'failure',
            self::ResearcherStatusChanged => ($this->metadata['is_active'] ?? false) ? 'success' : 'neutral',
            self::AnalysisCompleted => 'success',
            default => 'activity',
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }
}
