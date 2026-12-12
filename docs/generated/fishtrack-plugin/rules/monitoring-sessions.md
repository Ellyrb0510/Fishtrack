# Monitoring Sessions

FishTrack uses Form Requests for validating monitoring session creation and updates.

- **Create sessions**: Use `StoreMonitoringSessionRequest` which validates required fields including `site_id`, `species_id`, `count`, `date`, and optional `notes`.
- **Update sessions**: Use `UpdateMonitoringSessionRequest` which validates partial updates.
- **Never** inline validation in controllers - always use the Form Request.
- **Session status flow**: `planned` → `in_progress` → `completed` → `archived`. Use the status index migration for consistency.
- **Preferred pattern**: Controller calls `MonitoringSession::create()` or `->update()` after Form Request validation passes.

## Key patterns

- **Site-species pairing**: Each monitoring session links one site to one species with a count. The `monitoring_sessions` table has `site_id`, `species_id`, and `count` columns.
- **Video association**: Sessions may have an associated video path stored in `video_path`. Videos are processed separately via the `ProcessingJob` system.
- **Status tracking**: Always set the session status when creating or updating. Default to `planned` for new sessions.
- **User ownership**: Sessions are scoped to the authenticated user. Use `Auth::user()->id` or the `user_id` foreign key when querying.

## Example

```php
public function store(StoreMonitoringSessionRequest $request)
{
    $session = MonitoringSession::create([
        'user_id' => auth()->id(),
        'site_id' => $request->validated('site_id'),
        'species_id' => $request->validated('species_id'),
        'count' => $request->validated('count'),
        'date' => $request->validated('date'),
        'notes' => $request->validated('notes'),
        'status' => 'planned',
    ]);

    // Optionally trigger video processing
    if ($request->hasFile('video')) {
        // ... handle video upload
    }

    return redirect()->route('monitoring-sessions.index')
        ->with('status', 'Monitoring session created.');
}
```