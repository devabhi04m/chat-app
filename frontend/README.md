# frontend

Vue 3 SPA for the chat app. Vite, Pinia for state, Vue Router, Bootstrap for
styling.

## Setup

```
npm install
cp .env.example .env
npm run dev
```

The app expects the [backend](../backend) to already be running (both
`php artisan serve` and `php artisan reverb:start` - see its README).

## Env

```
VITE_API_BASE_URL=http://127.0.0.1:8008/api/v1
VITE_REVERB_APP_KEY=      # must match REVERB_APP_KEY in backend/.env
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8081
VITE_REVERB_SCHEME=http
```

Adjust `VITE_API_BASE_URL` and the port in `vite.config.js` if your backend
isn't running on the default ports.

## Structure

```
src/
  components/   NavBar, NewConversationModal
  views/        LoginView, RegisterView, ChatView
  stores/       auth, conversations, presence (Pinia)
  services/     api.js (axios instance), echo.js (websockets), tokenStorage.js
  router/       route definitions + auth guard
```

State lives in the Pinia stores, not the components. `conversations.js` is
the biggest one - it owns the conversation list, the active conversation's
messages, and the Echo channel subscriptions for new messages / typing
events. `presence.js` runs the online/offline heartbeat.

## Notes

- Both tokens live in localStorage (`tokenStorage.js`). The axios instance
  in `services/api.js` retries a request once on 401 by transparently
  refreshing the access token; if that fails too, it clears the session and
  redirects to `/login`.
- Websocket auth reuses the same bearer token as the REST API - there's no
  separate handshake, see `services/echo.js`.
