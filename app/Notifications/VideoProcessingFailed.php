<?php

namespace App\Notifications;

use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class VideoProcessingFailed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ProcessingJob $processingJob,
        public MonitoringSession $monitoringSession
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Video processing failed',
            'message' => "Processing for \"{$this->monitoringSession->title}\" has failed. Please check the session for details.",
            'session_id' => $this->monitoringSession->getKey(),
            'session_title' => $this->monitoringSession->title,
            'type' => 'error',
        ];
    }
}
