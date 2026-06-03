# Architecture

Laravel 13 handles the API, queue workers, storage, and database access.

## Backend decisions

- Auth uses a compact HS256 JWT service with DB-backed token revocation.
- Task APIs use Eloquent relations and indexed filters for common dashboard queries.
- Attachments are stored on the private `local` disk and downloaded through an authenticated endpoint.
- File processing runs through queued jobs for thumbnails and scan status updates.
- SSE is exposed at `/api/tasks/stream` as a simple real-time bridge for frontend polling replacement.

## Main tables

- `users`
- `tasks`
- `task_attachments`
- `task_comments`
- `api_tokens`

See `database/schema.sql` for the SQL version.
