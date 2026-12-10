---
name: fishtrack-monitoring
description: "Use this skill whenever working with FishTrack Laravel application - monitoring sessions, processing jobs, biodiversity metrics, and video processing. Triggers include creating/managing monitoring sessions, processing jobs, biodiversity measurements, and video processing workflows. Also use for FishTrack code reviews and refactoring to follow application conventions."
license: MIT
metadata:
  author: fish-tracking
---

# FishTrack Monitoring Skill

Best practices for working with the FishTrack Laravel application, organized as an index of rule files. Each rule file teaches what to do and why. For exact API syntax, verify with `search-docs`.

## Consistency first

Before applying any rule, check what the application already does. Laravel offers several valid approaches. The best choice is the one the codebase already uses, even if another pattern would be better in theory. Inconsistency is worse than a suboptimal pattern.

Check sibling files and related controllers, models, or tests for established patterns. If one exists, follow it. Don't introduce a second way. These rules are defaults for when no pattern exists yet, not overrides.

## How to apply

1. Check the changed files, nearby code, project configuration, and relevant tests for established patterns. Deviate only for a correctness or security defect, and call the deviation out.
2. Map every affected concern to the rule index below. Read each mapped rule file before editing. Skip unrelated rule files.
3. Make the smallest coherent change. Keep the application's architecture and naming instead of introducing a second pattern for the same job.
4. Verify version-sensitive Laravel APIs for the installed version with `search-docs`, or inspect the installed framework when `search-docs` is unavailable.
5. Run the narrowest relevant tests first, then the project's formatting and static-analysis checks when the change warrants them.
6. Re-read the diff against every mapped rule before finishing.

## Rule index

Cross-cutting changes often need more than one rule file.

| Concern | Read |
| --- | --- |
| Monitoring sessions and preferences | [`rules/monitoring-sessions.md`](rules/monitoring-sessions.md) |
| Processing jobs and job lifecycle | [`rules/processing-jobs.md`](rules/processing-jobs.md) |
| Biodiversity metrics and measurements | [`rules/biodiversity-metrics.md`](rules/biodiversity-metrics.md) |
| Video processing workflows | [`rules/video-processing.md`](rules/video-processing.md) |
| API responses and resources | [`rules/api-resources.md`](rules/api-resources.md) |
| Authentication and authorization | [`rules/auth-authorization.md`](rules/auth-authorization.md) |
| Form Requests and validation | [`rules/validation.md`](rules/validation.md) |
| Queue and scheduled task configuration | [`rules/queue-tasks.md`](rules/queue-tasks.md) |
| Cache and session configuration | [`rules/caching.md`](rules/caching.md) |
| Events and notifications | [`rules/events-notifications.md`](rules/events-notifications.md) |
| Mailables and mail assertions | [`rules/mail.md`](rules/mail.md) |
| Database migrations and schema | [`rules/migrations.md`](rules/migrations.md) |
| Model relationships and scopes | [`rules/eloquent.md`](rules/eloquent.md) |
| Controller patterns and route binding | [`rules/controllers.md`](rules/controllers.md) |
| Scheduled tasks and overlap protection | [`rules/scheduling.md`](rules/scheduling.md) |
| Collections, lazy iteration, bulk operations | [`rules/collections.md`](rules/collections.md) |
| Blade components, attributes, composers | [`rules/blade-views.md`](rules/blade-views.md) |
| Environment values and application configuration | [`rules/config.md`](rules/config.md) |
| Tests: coverage, factories, fakes, and assertions | the `testing-best-practices` skill |
| Naming, helpers, file boundaries, PHP style | [`rules/style.md`](rules/style.md) |
| Actions, services, dependencies, application structure | [`rules/architecture.md`](rules/architecture.md) |

## Decision rules

- Prefer framework features and existing application abstractions over new helpers or dependencies.
- Avoid speculative abstractions. Extract code when it creates a clear domain boundary, removes meaningful duplication, or makes behavior independently testable.
- Keep database access out of Blade views and prevent hidden N+1 queries across controllers, resources, jobs, and serialization.