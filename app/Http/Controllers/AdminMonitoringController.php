<?php

namespace App\Http\Controllers;

use App\Models\MonitoringSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminMonitoringController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View
    {
        $query = $request->query('q');
        $search = is_string($query) ? Str::limit(trim($query), 150, '') : '';
        $status = $request->query('status');
        $statuses = ['draft', 'queued', 'processing', 'completed', 'failed', 'cancelled'];
        $reportsOnly = $request->boolean('reports');

        $query = MonitoringSession::query()
            ->with(['user:id,name', 'video:id,original_filename', 'latestCompletedProcessingJob:id,monitoring_session_id,completed_at'])
            ->withCount('processingJobs')
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $query->where(static function (Builder $query) use ($search): void {
                    $query->whereLike('title', '%'.$search.'%')
                        ->orWhereLike('study_site', '%'.$search.'%')
                        ->orWhereHas('user', static fn (Builder $user): Builder => $user->whereLike('name', '%'.$search.'%'));
                });
            })
            ->when(in_array($status, $statuses, true), static fn (Builder $query): Builder => $query->where('status', $status))
            ->when($reportsOnly, static fn (Builder $query): Builder => $query->whereHas('latestCompletedProcessingJob'))
            ->latest('id');
        $sessions = ($search === '' ? $query->paginate(15) : $query->simplePaginate(15))->withQueryString();

        return view('admin.monitoring', [
            'sessions' => $sessions,
            'search' => $search,
            'status' => $status,
            'statuses' => $statuses,
            'reportsOnly' => $reportsOnly,
        ]);
    }
}
