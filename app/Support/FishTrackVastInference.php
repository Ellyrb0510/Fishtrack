<?php

namespace App\Support;

use App\Models\ProcessingJob;
use App\Models\Video;
use Closure;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FishTrackVastInference
{
    public function isEnabled(): bool
    {
        return is_string(config('services.fishtrack_vast.url'))
            && trim(config('services.fishtrack_vast.url')) !== '';
    }

    public function process(
        ProcessingJob $processingJob,
        Video $video,
        FilesystemAdapter $mediaDisk,
        string $annotatedVideoPath,
        string $detectionsPath,
        Closure $progressCallback,
    ): Response {
        $url = rtrim((string) config('services.fishtrack_vast.url'), '/');
        $token = config('services.fishtrack_vast.token');

        if ($url === '' || ! is_string($token) || trim($token) === '') {
            throw new RuntimeException('The Vast inference URL and API token must both be configured.');
        }

        $urlParts = parse_url($url);
        if (! is_array($urlParts)
            || strtolower((string) ($urlParts['scheme'] ?? '')) !== 'https'
            || ! isset($urlParts['host'])
            || isset($urlParts['user'])
            || isset($urlParts['pass'])
            || isset($urlParts['query'])
            || isset($urlParts['fragment'])) {
            throw new RuntimeException('The Vast inference URL must be a public HTTPS base URL.');
        }

        if (! $mediaDisk->providesTemporaryUrls() || ! $mediaDisk->providesTemporaryUploadUrls()) {
            throw new RuntimeException('Vast inference requires media storage with temporary download and upload URLs.');
        }

        $sourceExtension = strtolower(pathinfo($video->storage_path, PATHINFO_EXTENSION));
        if (! in_array($sourceExtension, ['avi', 'mkv', 'mov', 'mp4', 'webm'], true)) {
            throw new RuntimeException('The stored video format cannot be sent to Vast inference.');
        }

        $expiresAt = now()->addSeconds(
            (int) config('services.fishtrack_python.processing_timeout') + 900,
        );
        $annotatedUpload = $mediaDisk->temporaryUploadUrl(
            $annotatedVideoPath,
            $expiresAt,
            ['ContentType' => 'video/webm'],
        );
        $detectionsUpload = $mediaDisk->temporaryUploadUrl(
            $detectionsPath,
            $expiresAt,
            ['ContentType' => 'application/x-ndjson'],
        );

        $request = Http::baseUrl($url)
            ->connectTimeout(10)
            ->timeout((int) config('services.fishtrack_python.processing_timeout'))
            ->withToken($token)
            ->acceptJson()
            ->withOptions(['progress' => $progressCallback]);

        return $request->post('/process-remote', [
            'job_id' => (int) $processingJob->getKey(),
            'source_url' => $mediaDisk->temporaryUrl($video->storage_path, $expiresAt),
            'source_extension' => '.'.$sourceExtension,
            'annotated_video_path' => $annotatedVideoPath,
            'annotated_upload_url' => $annotatedUpload['url'],
            'annotated_upload_headers' => $this->normalizeHeaders($annotatedUpload['headers']),
            'detections_path' => $detectionsPath,
            'detections_upload_url' => $detectionsUpload['url'],
            'detections_upload_headers' => $this->normalizeHeaders($detectionsUpload['headers']),
            'confidence_threshold' => $processingJob->confidence_threshold === null
                ? null
                : (float) $processingJob->confidence_threshold,
        ]);
    }

    public function cancel(int $processingJobId): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $token = config('services.fishtrack_vast.token');
        if (! is_string($token) || trim($token) === '') {
            return;
        }

        try {
            Http::baseUrl(rtrim((string) config('services.fishtrack_vast.url'), '/'))
                ->connectTimeout(2)
                ->timeout(3)
                ->withToken($token)
                ->post('/cancel/'.$processingJobId)
                ->throw();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /** @param array<string, string|array<int, string>> $headers
     * @return array<string, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalizedHeaders = [];

        foreach ($headers as $name => $values) {
            $normalizedHeaders[$name] = is_array($values)
                ? implode(', ', $values)
                : (string) $values;
        }

        return $normalizedHeaders;
    }
}
