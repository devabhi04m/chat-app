# chat-app

A small real-time chat app. Laravel API on the backend (JWT auth, Reverb for
websockets), Vue 3 + Pinia on the frontend.

Two people (or a group) can message each other, see who's online, and see
typing indicators. That's it, no bells and whistles.

## Layout

```
backend/    Laravel API + Reverb websocket server
frontend/   Vue 3 SPA (Vite)
```

Each half has its own README with setup instructions. Short version:

```
cd backend && composer install && php artisan serve
cd backend && php artisan reverb:start
cd frontend && npm install && npm run dev
```

You need both the API server and the Reverb server running for anything to
work in real time (`php artisan serve` and `php artisan reverb:start`, in
separate terminals), plus `npm run dev` on the frontend. See
`backend/README.md` for env setup.

## Stack

- Laravel 11, `php-open-source-saver/jwt-auth` for stateless auth (no session
  cookies - just bearer tokens + a refresh token)
- Laravel Reverb for the websocket side (private/presence channels)
- Vue 3 (`<script setup>`), Vue Router, Pinia
- Bootstrap 5 for styling, because this app doesn't need a design system

## Notes

- Auth is pure JWT: access token + refresh token, no Laravel sessions
  involved. The frontend authenticates its websocket connection with the
  same bearer token (see `frontend/src/services/echo.js`).
- "Online" status is a dumb heartbeat (`last_seen_at` on the user, pinged
  every so often) rather than tracking socket connections directly. Simple
  and good enough for a small app.
- SQLite by default for local dev, swap `DB_CONNECTION` if you want
  Postgres/MySQL.
