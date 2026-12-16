# Task Board

A small task board for a team: add tasks, move them through `todo` → `in_progress` → `done`, and see what's overdue.

Built with Laravel 13 (PHP 8.5), SQLite, and a Blade page with plain JavaScript.

## Requirements

- PHP 8.3+ with the `pdo_sqlite` extension
- Composer

No Node.js or database server is needed.

## Install and run

```bash
git clone <this-repo-url> task-board
cd task-board

composer install
cp .env.example .env            # Windows PowerShell: copy .env.example .env
php artisan key:generate

php -r "touch('database/database.sqlite');"   # create the SQLite database file
php artisan migrate

php artisan serve
```

Open http://127.0.0.1:8000.

## Run the tests

```bash
php artisan test
```

Tests use an in-memory SQLite database, so they never touch your data.

## API

All endpoints return JSON.

| Method | Path | Purpose | Success |
|---|---|---|---|
| GET | `/api/tasks` | List tasks, optional `?status=` filter | 200 |
| POST | `/api/tasks` | Create a task | 201 |
| PATCH | `/api/tasks/{id}` | Update any field of a task | 200 |
| DELETE | `/api/tasks/{id}` | Delete a task | 204 |

Task fields: `title` (required, max 100 characters), `description` (optional), `status` (`todo`, `in_progress` or `done`, defaults to `todo`), `due_date` (optional, `YYYY-MM-DD`), plus `created_at`, `updated_at` and a computed `is_overdue`.

Errors:

- 422 with a message for each invalid field, e.g. `{"message": "...", "errors": {"title": ["The title field is required."]}}`
- 404 with `{"message": "Task not found."}`

`requests.http` has example requests for every endpoint and error case (works with the VS Code REST Client extension).

## Decisions and trade-offs

- Laravel + SQLite. Laravel gives routing, validation, an ORM and a test client out of the box, so the time went into the features. SQLite needs no server, so the app runs with only PHP installed.
- Routes are under `/api`. The suggested paths were `/tasks`; I kept Laravel's `/api` prefix so the page (`/`) and the API are clearly separate, and so every `/api/*` error is returned as JSON.
- Validation lives in the API. The form has `required` and `maxlength` for quick feedback, but the API is the real check because anyone can call it directly. SQLite does not enforce string length, so the 100-character limit is enforced by validation.
- PATCH updates only the fields that are sent. `title` uses `sometimes|required`: it can be left out, but cannot be set to blank. This lets the board change just the status.
- Statuses are defined once in `Task::STATUSES`. Validation, the form options and the board columns all come from it, so adding a status needs no HTML changes. The column is a plain string rather than a database enum because SQLite has no real enum type.
- "Overdue" is computed in the model (`is_overdue`), not stored, because it changes every day. It is true when the due date is before today and the status is not `done`; a task due today is not overdue yet.
- Blade + plain JavaScript, no build step. CSS and JS are plain files in `public/`, so there is no Node.js or Vite setup. The trade-off is no bundling or minifying, which doesn't matter at this size.
- The board reloads all tasks after every change. Simple and always in sync with the database, even if someone else changed a task. With many tasks I would update only the changed card.
- Task text is rendered with `textContent`, never `innerHTML`, so a task title containing HTML is shown as text and cannot run scripts (XSS).
- No login. The scenario says anyone on the team can add tasks.

## What I'd do with more time

- Stretch goals: search by title, sort by due date, drag and drop between columns, Docker Compose.
- Move validation into Form Request classes and use API Resources for the response shape.
- Make the timezone configurable. The app uses UTC, so for a team in UTC+8 a task becomes overdue at 8 a.m. local time instead of midnight.
- Pagination for large boards.
- Browser tests for the frontend (e.g. Laravel Dusk or Playwright).

## Use of AI tools

I used Claude Code and ChatGPT as development assistants throughout this project. They helped me review the assessment requirements, ensure that no core requirements were overlooked, and identify potential issues in my implementation logic.

I also used AI to quickly generate straightforward code and repetitive components to improve development efficiency. I reviewed the generated code to ensure that its behaviour and logic matched my intended design before incorporating it into the project.

AI was used to support development, improve code quality, and reduce development time while ensuring that I understood the implementation and could explain and extend the code independently.

## Time spent
About 4 hours.