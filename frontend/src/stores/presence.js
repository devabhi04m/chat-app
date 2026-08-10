import { defineStore } from 'pinia'
import api from '../services/api'

let heartbeatInterval = null

export const usePresenceStore = defineStore('presence', {
  state: () => ({
    onlineUserIds: new Set(),
  }),

  actions: {
    startHeartbeat() {
      this.sendHeartbeat()
      heartbeatInterval = setInterval(() => this.sendHeartbeat(), 30000)
    },

    stopHeartbeat() {
      if (heartbeatInterval) {
        clearInterval(heartbeatInterval)
        heartbeatInterval = null
      }
    },

    async sendHeartbeat() {
      try {
        await api.post('/presence/heartbeat')
      } catch {
        // ignore transient failures
      }
    },
  },
})
