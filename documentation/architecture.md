# Architecture

## Overview

The project is split into a Laravel backend and a Nuxt frontend. Laravel owns authentication, API routing, MySQL persistence, file storage, queue jobs, and Server-Sent Events. Nuxt consumes the API through runtime configuration and provides the task dashboard experience.

## Backend

- Laravel exposes REST endpoints under `/api`.
- Authentication uses a compact HS256 JWT service. Issued token IDs are stored in MySQL so logout can revoke tokens.
- MySQL is the default database for runtime and tests. The schema is represented by Laravel migrations and `backend/database/schema.sql`.
- Task queries use indexed columns for status, priority, due date, assignee, and common compound filters.
- Attachments are stored on Laravel's private `local` disk and downloaded only through authenticated API routes.
- Attachment uploads validate MIME type and size, then dispatch a queue job to generate image thumbnails and simulate virus scanning by marking files clean.
- Queue jobs cover task assignment notification logging, bulk status updates, file processing, and CSV export.

## Frontend

- Nuxt/Vue renders login and dashboard pages.
- Pinia stores the JWT and current user state.
- Composables isolate API access, tasks, attachments, comments, and auth flows.
- The dashboard supports CRUD, filters, sorting, pagination, drag-and-drop upload, upload progress, comments, and toast notifications.

## Realtime Flow

- The frontend opens an `EventSource` connection to `/api/tasks/stream`.
- Because native EventSource cannot send authorization headers, the JWT is passed as an `access_token` query parameter for this SSE route.
- The Laravel JWT middleware accepts either a Bearer header or the SSE query token.
- The stream emits task snapshots every few seconds. The dashboard refreshes the task list and keeps the selected task in sync.
- Manual refresh remains available as a fallback if the stream disconnects.

## Deployment Notes

- Use MySQL in every environment.
- Run `php artisan migrate --force` during deployment.
- Run a queue worker for background processing: `php artisan queue:work --tries=3`.
- Configure `NUXT_PUBLIC_API_BASE` to the deployed Laravel API URL.
- Keep uploaded files on private storage or replace the local disk with a private object storage disk.
