<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const email = ref('')
const password = ref('')
const submitting = ref(false)
const errorMessage = ref('')

async function handleSubmit() {
  submitting.value = true
  errorMessage.value = ''
  try {
    await authStore.login({ email: email.value, password: password.value })
    router.push(route.query.redirect || { name: 'chat' })
  } catch (err) {
    errorMessage.value = err.response?.data?.message ?? 'Login failed. Please try again.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="d-flex align-items-center justify-content-center min-vh-100 bg-light">
    <div class="card shadow-sm" style="width: 100%; max-width: 400px;">
      <div class="card-body p-4">
        <h1 class="h4 mb-4 text-center">
          <i class="bi bi-chat-dots me-2"></i>Chat
        </h1>
        <div v-if="errorMessage" class="alert alert-danger py-2">{{ errorMessage }}</div>
        <form @submit.prevent="handleSubmit">
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input
              id="email"
              v-model="email"
              type="email"
              class="form-control"
              required
              autofocus
            />
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input
              id="password"
              v-model="password"
              type="password"
              class="form-control"
              required
            />
          </div>
          <button type="submit" class="btn btn-primary w-100" :disabled="submitting">
            {{ submitting ? 'Signing in…' : 'Sign in' }}
          </button>
        </form>
        <p class="text-center mt-3 mb-0 small">
          Don't have an account?
          <router-link :to="{ name: 'register' }">Register</router-link>
        </p>
      </div>
    </div>
  </div>
</template>
