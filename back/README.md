# Portfolio API

Laravel 13 JSON API for the portfolio frontend (`../front`): public projects, a contact form, and an owner-only admin (Sanctum token auth).

## Run it

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed     # prints the admin password once if ADMIN_PASSWORD is empty
php artisan storage:link       # serves uploaded project images
php artisan serve              # http://localhost:8000
php artisan test
```

Set in `.env`: `FRONTEND_URL` (CORS), `PORTFOLIO_OWNER_EMAIL` + `MAIL_*` (contact notifications), `ADMIN_*`.
In production use `QUEUE_CONNECTION=database` and run `php artisan queue:work`.

## Endpoints (`/api/v1`)

| Method | Path | Auth | Notes |
|---|---|---|---|
| GET | `/projects` | – | published only; `?kind=` (English kind), `?featured=1`, `?per_page=`, `?page=` |
| GET | `/projects/{slug}` | – | `meta.random_slug` for "another project" |
| POST | `/contact` | – | `name, email, message`, optional `whatsapp`; honeypot field `website`; 3/min, 10/h per IP |
| POST | `/auth/login` | – | 5/min per email+IP; returns a Bearer token |
| GET | `/auth/me`, POST `/auth/logout` | token | |
| GET | `/settings` | – | contact email, WhatsApp, social links shown on the site |
| GET/PUT | `/admin/settings` | token | `{ email, whatsapp, socials: [{platform, url}] }`, one link per platform |
| PUT | `/admin/profile` | token | `name`, `email`, `password` (+ `password_confirmation`); email/password changes need `current_password` |
| GET | `/admin/stats` | token | counts + latest messages for the dashboard overview |
| GET/POST/PUT/DELETE | `/admin/kinds` | token | the list projects pick a kind from; delete returns 409 while it has projects |
| GET/POST | `/admin/projects` | token | includes drafts; `kind_id` must be one of `/admin/kinds` |
| GET/PUT/PATCH/DELETE | `/admin/projects/{slug}` | token | to upload an image on update, `POST` with `_method=PUT` |
| GET | `/admin/contacts` | token | `?status=new\|read\|replied\|spam` |
| PATCH/DELETE | `/admin/contacts/{id}` | token | `{ "status": "read" }` |

Translatable fields (`summary`, `challenge`, `solution`, a kind's `name`) are `{ "ar": "...", "en": "..." }`. A project's `kind` is `{ key, ar, en, order }`; the site builds its filter chips from the published projects, so a kind with nothing published never shows. Public list responses use `no-cache` + `ETag` (instant updates, cheap 304s). Errors share one shape: `{ "message": "...", "errors"?: {...} }`.

## Structure

```
app/
  Actions/        one class per use case (SaveProject, DeleteProject, StoreContact)
  Enums/          ContactStatus
  Http/
    Controllers/Api/V1/ (+ Admin/)   thin: validate -> action -> resource
    Requests/     validation (FormRequests)
    Resources/    the JSON shape
  Models/         Project, Contact, User (+ Concerns/HasUniqueSlug)
  Notifications/  NewContactMessage (queued mail, reply-to = visitor)
config/portfolio.php   app-specific settings
routes/api.php         versioned routes
tests/Feature/Api/     32 tests
```

Design notes: no repository layer (Eloquent is enough here; Actions hold the multi-step logic); no public registration; slugs never change after creation; a mail failure never loses a message.
