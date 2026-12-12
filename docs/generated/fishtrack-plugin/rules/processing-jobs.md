# Processing Jobs

FishTrack processes video and data files asynchronously using Laravel Queues.

- **Job types**: `ProcessVideoJob` processes uploaded videos, `PersistVideoProcessingResults` stores computation results, `ModelConfidenceThreshold` job handles threshold adjustments.
- **Job chaining**: Use `->after()` to chain dependent jobs. Example: `ProcessVideoJob` completes before `PersistVideoProcessingResults`.
- **Job uniqueness**: Use the `unique` attempt to prevent duplicate processing of the same video.
- **Failure handling**: Jobs should gracefully handle failures and not leave partial state. Use `finally()` or `after()` hooks for cleanup.
- **Monitoring**: Use Horizon to monitor job throughput and failure rates. Set up alerts for job failure spikes.

## Key patterns

- **Queue configuration**: Jobs are configured in `config/queue.php` with the `sync` driver for local development and `database` or `redis` for production.
- **Job heartbeat**: ProcessVideoJob sends heartbeats every 30 seconds during long-running processing.
- **Result persistence**: After video processing completes, `PersistVideoProcessingResults` stores the analysis results in the `model_settings` table or `abundance_results` table.
- **Backoff configuration**: Use `->delay(60)` for retryable jobs, or `->after($seconds)` for dependent jobs.

## Example

```php
public function processVideo(ProcessVideoJob $job, $videoPath)
{
    $result = VideoProcessor::process($videoPath);
    
    // Optional: chain to next job
    $job->after(PersistVideoProcessingResults::class, ['result' => $result]);
    
    return $result;
}
```