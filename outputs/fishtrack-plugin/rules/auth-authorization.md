# Authentication and Authorization

FishTrack uses Laravel's built-in authentication with custom authorization policies.

- **User model**: Extends `Authenticatable` with `HasRoles` for role-based access control. Roles: `user`, `researcher`, `admin`.
- **Gate policies**: Define policies for `MonitoringSession`, `Species`, `Site`, `AbundanceResult`, and `Video` models.
- **Policy methods**: `view`, `create`, `update`, `delete`, `publish` are the standard policy methods used.
- **Middleware**: Use `auth:sanctum` for API routes and `web` middleware for browser routes.
- **Resource ownership**: Most resources are scoped to the authenticated user. Use `AuthorizationServiceProvider::class` for policies.

## Key patterns

- **MonitoringSession policy**: Users can view their own sessions. Researchers can update sessions they own. Admins can manage all sessions.
- **Species policy**: Everyone can view species. Only admins can create/edit species.
- **Site policy**: Users can view sites. Researchers can create sites. Admins can delete sites.
- **AbundanceResult policy**: Users can view results from their own sessions. Only the creator can update/delete.
- **Video policy**: Users can upload videos to their sessions. Only the session owner can delete videos.

## Example

```php
// Policy
public function update(User $user, MonitoringSession $session)
{
    return $user->id === $session->user_id || $user->hasRole('admin');
}

// In controller
public function update(UpdateMonitoringSessionRequest $request, MonitoringSession $session)
{
    $this->authorize('update', $session);
    // ... update logic
}
```