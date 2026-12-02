# TaskFlow API

A RESTful project and task management API built with **Laravel**, **Sanctum** token authentication and a **PHPUnit** feature test suite. Users register, create projects, and manage tasks inside them. Every user can only ever see and change their own data.

## Features

- Token authentication (register, login, logout) with Laravel Sanctum
- Projects and nested tasks with full CRUD
- Policy-based authorization, so one user can never read or modify another user's data
- Form Request validation with consistent JSON error responses (HTTP 422)
- API Resources for a stable, explicit response shape
- Pagination, project search, and task filtering by status
- A backed PHP enum (`TaskStatus`) instead of magic strings
- Database indexes and cascading deletes, with task counts loaded in a single query
- Rate limiting on the login and registration endpoints
- Feature tests covering authentication, validation, authorization and filtering

## Tech stack

PHP 8.2+, Laravel 11 or newer, Laravel Sanctum, SQLite (default) or MySQL/PostgreSQL, PHPUnit.

## Getting started

### Quick setup

```bash
./setup.sh
```

This creates a fresh Laravel app next to this folder, installs Sanctum, copies the source in, migrates the database and runs the tests. Then:

```bash
cd ../taskflow-api-app
php artisan serve
```

### Manual setup

```bash
composer create-project laravel/laravel taskflow-api-app
cd taskflow-api-app
php artisan install:api

# copy app/, database/, routes/ and tests/ from this repository into the app
php artisan migrate
php artisan serve
```

## Running the tests

```bash
php artisan test
```

## API reference

All endpoints are prefixed with `/api`. Send `Accept: application/json`, and for protected routes send `Authorization: Bearer <token>`.

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| POST | `/register` | No | Create an account and receive a token |
| POST | `/login` | No | Log in and receive a token |
| POST | `/logout` | Yes | Revoke the current token |
| GET | `/projects` | Yes | List your projects (`?search=`, `?page=`) |
| POST | `/projects` | Yes | Create a project |
| GET | `/projects/{project}` | Yes | Show a project |
| PUT/PATCH | `/projects/{project}` | Yes | Update a project |
| DELETE | `/projects/{project}` | Yes | Delete a project and its tasks |
| GET | `/projects/{project}/tasks` | Yes | List tasks (`?status=todo\|in_progress\|done`, `?page=`) |
| POST | `/projects/{project}/tasks` | Yes | Create a task |
| GET | `/tasks/{task}` | Yes | Show a task |
| PUT/PATCH | `/tasks/{task}` | Yes | Update a task |
| DELETE | `/tasks/{task}` | Yes | Delete a task |

### Example

```bash
# Register
curl -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Ada Obi","email":"ada@example.com","password":"password123","password_confirmation":"password123"}'

# Create a project (replace TOKEN)
curl -X POST http://localhost:8000/api/projects \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN" \
  -d '{"name":"Website redesign","description":"Refresh the marketing site."}'

# Add a task
curl -X POST http://localhost:8000/api/projects/1/tasks \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN" \
  -d '{"title":"Design the schema","due_date":"2026-12-20"}'
```

## Design decisions

- **Authorization through policies.** `ProjectPolicy` and `TaskPolicy` decide access. A task is owned through its parent project, so one rule protects the whole hierarchy. Cross-account access returns 403, and the tests prove it for every endpoint that reads or changes data.
- **Authorize before validate.** Task and project update requests check authorization inside the Form Request, so a user who does not own the resource gets a 403 instead of validation feedback about someone else's data.
- **No account enumeration.** Login returns the same generic error for an unknown email and a wrong password.
- **Avoiding N+1 queries.** Project lists use `withCount('tasks')` so task totals come from one query.
- **Shallow nested routes.** Tasks are listed and created under a project, but read, updated and deleted by their own id, which keeps URLs short.
- **Enum-backed status.** `TaskStatus` is cast on the model and validated with `Rule::enum`, so invalid values cannot reach the database.

## Possible next steps

- Task assignment and comments
- Soft deletes and an activity log
- API documentation generated from the routes (for example Scribe)
- Queued email notifications for due tasks
- Docker setup and a CI workflow that runs the tests on every push
