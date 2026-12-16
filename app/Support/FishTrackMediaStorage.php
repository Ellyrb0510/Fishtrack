<?php

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class FishTrackMediaStorage
{
    public function diskName(): string
    {
        return (string) config('filesystems.media_disk', 'local');
    }

    public function disk(): FilesystemAdapter
    {
        return Storage::disk($this->diskName());
    }

    public function isLocal(): bool
    {
        return $this->diskName() === 'local';
    }

    public function stageForPython(string $storagePath, string $stagingPath): string
    {
        if ($this->isLocal()) {
            return $storagePath;
        }

        $this->copyStream($this->disk(), $storagePath, Storage::disk('local'), $stagingPath);

        return $stagingPath;
    }

    public function publishPythonArtifact(string $localPath, string $storagePath): void
    {
        if ($this->isLocal()) {
            return;
        }

        $this->copyStream(Storage::disk('local'), $localPath, $this->disk(), $storagePath);
    }

    private function copyStream(FilesystemAdapter $source, string $sourcePath, FilesystemAdapter $destination, string $destinationPath): void
    {
        $stream = $source->readStream($sourcePath);

        if (! is_resource($stream)) {
            throw new RuntimeException('A FishTrack media file could not be opened for transfer.');
        }

        try {
            if (! $destination->writeStream($destinationPath, $stream)) {
                throw new RuntimeException('A FishTrack media file could not be transferred.');
            }
        } catch (\Throwable $exception) {
            try {
                $destination->delete($destinationPath);
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        } finally {
            fclose($stream);
        }
    }
}
