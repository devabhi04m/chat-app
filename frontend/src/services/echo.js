import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { tokenStorage } from './tokenStorage'

window.Pusher = Pusher

let echoInstance = null

// auth'd via the JWT bearer token, not a session cookie - we don't have session auth here
export function getEcho() {
  if (echoInstance) return echoInstance

  const apiBase = import.meta.env.VITE_API_BASE_URL.replace(/\/api\/v1\/?$/, '')

  echoInstance = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    wssPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: `${apiBase}/broadcasting/auth`,
    auth: {
      headers: {
        Authorization: `Bearer ${tokenStorage.getAccessToken()}`,
      },
    },
  })

  return echoInstance
}

export function disconnectEcho() {
  echoInstance?.disconnect()
  echoInstance = null
}
