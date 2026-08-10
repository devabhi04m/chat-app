# backend

Laravel API for the chat app. Handles auth, conversations, messages, and
broadcasts real-time events over Reverb (websockets).

## Requirements

- PHP 8.2+
- Composer
- Node (only needed if you're building the `resources/` assets - the SPA
  itself lives in `../frontend`)

## Setup

```
composer install
cp .env.example .env
php artisan key:generate
```

By default this uses SQLite (`DB_CONNECTION=sqlite`). Create the database
file and run migrations:

```
touch database/database.sqlite
php artisan migrate
```

If you'd rather use MySQL/Postgres, just change the `DB_*` vars in `.env`
and skip the `touch`.

### JWT

Auth is JWT-based (`php-open-source-saver/jwt-auth`), not session cookies.
Generate a secret:

```
php artisan jwt:secret
```

### Reverb (websockets)

Set these in `.env` (values just need to match between here and the
frontend's `.env`):

```
REVERB_APP_ID=chat-app
REVERB_APP_KEY=your-key-here
REVERB_APP_SECRET=your-secret-here
REVERB_HOST=localhost
REVERB_PORT=8081
REVERB_SCHEME=http
```

Also set `FRONTEND_URL` to wherever the Vue app is running (defaults to
`http://localhost:5179`) - it's used for CORS.

### Running it

You need two processes for real-time to actually work:

```
php artisan serve          # the API, http://127.0.0.1:8000 by default
php artisan reverb:start   # the websocket server
```

If you're only touching the queue, add `php artisan queue:listen` too;
messages broadcast synchronously by default here so it's not required for
basic chat, but the seeder/factories may push jobs.

## API

Everything lives under `/api/v1`. Routes are in `routes/api/v1.php`:

- `POST /auth/register`, `/auth/login`, `/auth/refresh`, `/auth/logout`
- `GET /auth/me`
- `GET /users` - look up users by email (for starting a conversation)
- `GET/POST /conversations`, `GET /conversations/{id}`
- `GET/POST /conversations/{id}/messages`
- `POST /conversations/{id}/typing`
- `POST /conversations/{id}/read`
- `POST /presence/heartbeat`

Broadcasting auth for private/presence channels goes through
`/broadcasting/auth`, authenticated with the same bearer token as
everything else (see `routes/channels.php`).

## Tests

```
php artisan test
```

Feature tests cover auth, conversations, messages, presence, and user
lookup. Uses an in-memory SQLite connection, so no extra setup needed.
