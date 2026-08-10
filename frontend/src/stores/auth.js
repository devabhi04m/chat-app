import { defineStore } from 'pinia'
import api from '../services/api'
import { tokenStorage } from '../services/tokenStorage'
import { disconnectEcho } from '../services/echo'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    isAuthenticated: !!tokenStorage.getAccessToken(),
    loading: false,
    error: null,
  }),

  actions: {
    async register({ name, email, password, password_confirmation }) {
      this.loading = true
      this.error = null
      try {
        const { data } = await api.post('/auth/register', {
          name,
          email,
          password,
          password_confirmation,
        })
        this.setSession(data)
      } catch (err) {
        this.error = err.response?.data?.message ?? 'Registration failed.'
        throw err
      } finally {
        this.loading = false
      }
    },

    async login({ email, password }) {
      this.loading = true
      this.error = null
      try {
        const { data } = await api.post('/auth/login', { email, password })
        this.setSession(data)
      } catch (err) {
        this.error = err.response?.data?.message ?? 'Invalid credentials.'
        throw err
      } finally {
        this.loading = false
      }
    },

    async fetchUser() {
      const { data } = await api.get('/auth/me')
      this.user = data.data
      this.isAuthenticated = true
    },

    async logout() {
      try {
        await api.post('/auth/logout', {
          refresh_token: tokenStorage.getRefreshToken(),
        })
      } catch {
        // ignore network/logout errors, clear local session regardless
      }
      disconnectEcho()
      this.clearSession()
    },

    setSession(data) {
      tokenStorage.setTokens(data.access_token, data.refresh_token)
      this.user = data.user
      this.isAuthenticated = true
    },

    clearSession() {
      tokenStorage.clear()
      this.user = null
      this.isAuthenticated = false
    },
  },
})
