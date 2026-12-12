# Video Processing

FishTrack processes uploaded videos to extract biodiversity data.

- **Video upload endpoint**: Use `StoreVideoRequest` for video upload validation. It checks file type (video/*), size limits (configurable, typically 500MB-2GB), and required metadata.
- **Video processing pipeline**: `ProcessVideoJob` → video analysis → `PersistVideoProcessingResults` → store results.
- **FFmpeg dependency**: All video processing relies on FFmpeg being available in the server environment. Verify FFmpeg path in `.env` or deployment config.
- **Video thumbnail**: Generate a thumbnail frame at 3 seconds into the video for display in the UI.
- **Storage**: Store original videos in the configured video disk (default: local or S3/R2). Thumbnails stored in the `public` disk.
- **Processing timeout**: Set reasonable timeouts for video jobs. Long videos may need to be split into segments.

## Key patterns

- **File validation**: `StoreVideoRequest` validates MIME type, size, and duration limits.
- **Job dispatch**: Videos are dispatched as `ProcessVideoJob` with the video path and site/species associations.
- **Result storage**: Processed results are stored in `abundance_results`, `model_settings`, or custom result tables.
- **Error handling**: If FFmpeg fails or times out, the job should fail gracefully and the error should be logged for manual review.

## Example

```php
public function storeVideo(StoreVideoRequest $request)
{
    $video = $request->file('video');
    $path = $video->store('videos', 'public'); // or configured disk
    
    ProcessVideoJob::dispatch($path, $request->site_id, $request->species_id);
    
    return back()->with('status', 'Video queued for processing.');
}
```