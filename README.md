# StrategAI | Feature 3

StrategAI was an academic team project for planning business strategies. This portfolio edition focuses on Feature 3 (F3). It lets a user create and edit a business project, select report sections, and generate a strategy report in English or Arabic.

**Stack**

React, React Router, Vite, and Tailwind CSS on the frontend. Laravel 13, PHP, Eloquent, and SQLite or MySQL on the backend. Groq provides text generation.

## My contribution

I am Taima Turabe. I built the F3 React workflow for collecting business details, listing and editing projects, and selecting report sections. I implemented the Laravel project CRUD API, project and report models and migrations, and the Groq integration for generating, parsing, and storing bilingual reports.

The frontend starts from my academic F3 snapshot at `90efd87`. This standalone edition uses a fresh repository and includes a minimal in-page result view for demonstrating the F3 handoff.

## API

| Method | Endpoint | Purpose |
| --- | --- | --- |
| `GET` | `/api/projects` | List the demo owner's projects |
| `POST` | `/api/projects` | Create a project |
| `GET` | `/api/projects/{id}` | Read one project |
| `PUT`, `PATCH` | `/api/projects/{id}` | Update a project |
| `DELETE` | `/api/projects/{id}` | Delete a project and its reports |
| `POST` | `/api/reports/generate` | Generate and save selected sections for a project |
| `GET` | `/api/reports/{id}` | Retrieve a saved report with its project |

Project creation requires `name` and `business_type`. Optional fields include `description`, `stage`, `employees`, `budget`, `market`, `competitors`, and `language`. Use `English` or `العربية` for `language`. Use `Accept: application/json` for API requests and `Content-Type: application/json` when sending JSON.

The following body requests two report sections.

```json
{
  "project_id": 1,
  "selected_sections": ["swot", "marketing"]
}
```

Use the ID returned by project creation. Valid sections are `swot`, `pricing`, `risk`, `kpi`, `marketing`, and `growth`. Send `["bundle"]` to request all six.

## Reports and database

The Laravel API builds a prompt from the project's business details and requested sections. It calls Groq's chat completions endpoint over HTTPS using `GROQ_API_KEY` and `GROQ_MODEL` from the server environment. The project's language controls the report text. Section IDs stay consistent across both languages, and the React result view sets text direction automatically. [Groq API reference](https://console.groq.com/docs/api-reference), [Groq model catalog](https://console.groq.com/docs/models)

`projects` stores the business profile and report language. Each project belongs to a `users` record and can have multiple `reports`. Reports store the selected section IDs and generated contents as JSON, along with the demo credit cost. Deleting a project cascades to its reports. The local seeder creates a synthetic owner for the single-user demo.

## Local setup

Use Node.js 22.12+ or 24, npm, PHP 8.3+ with the extensions required by Composer, and Composer 2. On Windows, enable the PHP `zip` extension for Composer archive extraction. For default SQLite use `pdo_sqlite`. For MySQL use `pdo_mysql` and an empty database you have created locally.

**Backend**

Run these commands from the repository root in PowerShell.

```powershell
Set-Location laravel
Copy-Item .env.example .env
if (-not (Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

For MySQL, skip creating the SQLite file, set `DB_CONNECTION=mysql`, and fill in the `DB_*` settings in `laravel/.env` before migrating. To enable report generation, set `GROQ_API_KEY` in `laravel/.env` and choose a model available to your Groq account. Project CRUD works with the Groq key left blank.

**Frontend**

Open a second terminal at the repository root.

```powershell
Set-Location frontend
Copy-Item .env.example .env
npm ci
npm run dev -- --host 127.0.0.1 --port 5173 --strictPort
```

Open `http://127.0.0.1:5173`. If you change the API address, update `VITE_API_BASE_URL` in `frontend/.env` and keep the `/api` suffix. If you change the frontend origin, set the matching `FRONTEND_URL` in `laravel/.env`. Restart the relevant development server after edits. Build the frontend with `npm run build`.

## Academic team attribution and limitations

- **Taima Turabe** implemented F3 project intake, project management, and AI report generation.
- **Fatima Othman (`fatima-othman`)** contributed the original project setup, F1, and F2.
- **`Jihad-j`** contributed F2 workflows.
- **`AsmaaMusa`** contributed the team's F4 report interface.

This portfolio includes F3 and the supporting Laravel skeleton. The team's F1, F2, and F4 feature implementations are outside its scope. The Laravel skeleton is credited to the Laravel contributors under the MIT license. [Laravel skeleton](https://github.com/laravel/laravel)

This is a local academic demo. Its API assumes one seeded owner, and credits illustrate report cost. It has no login, per-user authorization, payments, or credit ledger. Run it on loopback and use synthetic inputs because the report prompt sends business details to Groq. Review generated output before relying on it.
