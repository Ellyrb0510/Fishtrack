<?php

namespace App\Notifications;

use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class VideoProcessingComplete extends Notification implements ShouldQueue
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
            'title' => 'Video processing complete',
            'message' => "Processing for \"{$this->monitoringSession->title}\" has completed successfully.",
            'session_id' => $this->monitoringSession->getKey(),
            'session_title' => $this->monitoringSession->title,
            'type' => 'success',
        ];
    }
}
