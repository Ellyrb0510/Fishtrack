<?php

namespace App\Models;

use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'original_filename', 'storage_path', 'mime_type', 'file_size', 'processing_status'])]
#[Hidden(['storage_path'])]
class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    /**
     * Get the user who uploaded the video.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get monitoring sessions created from this video.
     */
    public function monitoringSessions(): HasMany
    {
        return $this->hasMany(MonitoringSession::class);
    }

    public function retainedMonitoringSessions(): HasMany
    {
        return $this->monitoringSessions()->withTrashed()->where(
            static fn (Builder $query): Builder => $query->whereNull('deleted_at')->orWhereHas('processingJobs', fn ($q) => $q->whereNotIn('status', ['failed', 'cancelled'])),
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
            'file_size' => 'integer',
        ];
    }
}
