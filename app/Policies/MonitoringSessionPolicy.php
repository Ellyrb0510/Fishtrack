<?php

namespace App\Policies;

use App\Models\MonitoringSession;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MonitoringSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MonitoringSession $monitoringSession): Response
    {
        return $user->isAdministrator() || $user->id === $monitoringSession->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function process(User $user, MonitoringSession $monitoringSession): Response
    {
        return $user->id === $monitoringSession->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, MonitoringSession $monitoringSession): Response
    {
        if ($user->isAdministrator()) {
            return in_array($monitoringSession->status, ['queued', 'processing'], true)
                ? Response::deny('Wait for the current processing run to finish before editing this survey.')
                : Response::allow();
        }

        if ($user->id !== $monitoringSession->user_id) {
            return Response::denyAsNotFound();
        }

        return $this->isEditableDraft($monitoringSession)
            ? Response::allow()
            : Response::deny('Only draft sessions can be edited.');
    }

    public function delete(User $user, MonitoringSession $monitoringSession): Response
    {
        if ($user->id !== $monitoringSession->user_id) {
            return Response::denyAsNotFound();
        }

        return $this->isEditableDraft($monitoringSession)
            ? Response::allow()
            : Response::deny('Only draft sessions can be deleted.');
    }

    private function isEditableDraft(MonitoringSession $monitoringSession): bool
    {
        return $monitoringSession->status === 'draft'
            && ! ($monitoringSession->processing_jobs_exists ?? $monitoringSession->processingJobs()->exists());
    }
}
