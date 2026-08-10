<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const submitting = ref(false)
const errorMessage = ref('')
const fieldErrors = ref({})

async function handleSubmit() {
  submitting.value = true
  errorMessage.value = ''
  fieldErrors.value = {}
  try {
    await authStore.register({
      name: name.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    router.push({ name: 'chat' })
  } catch (err) {
    errorMessage.value = err.response?.data?.message ?? 'Registration failed. Please try again.'
    fieldErrors.value = err.response?.data?.errors ?? {}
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
          <i class="bi bi-chat-dots me-2"></i>Create account
        </h1>
        <div v-if="errorMessage" class="alert alert-danger py-2">{{ errorMessage }}</div>
        <form @submit.prevent="handleSubmit">
          <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <input id="name" v-model="name" type="text" class="form-control" required autofocus />
            <div v-if="fieldErrors.name" class="text-danger small mt-1">{{ fieldErrors.name[0] }}</div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input id="email" v-model="email" type="email" class="form-control" required />
            <div v-if="fieldErrors.email" class="text-danger small mt-1">{{ fieldErrors.email[0] }}</div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input id="password" v-model="password" type="password" class="form-control" required />
            <div v-if="fieldErrors.password" class="text-danger small mt-1">{{ fieldErrors.password[0] }}</div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="password_confirmation">Confirm password</label>
            <input
              id="password_confirmation"
              v-model="passwordConfirmation"
              type="password"
              class="form-control"
              required
            />
          </div>
          <button type="submit" class="btn btn-primary w-100" :disabled="submitting">
            {{ submitting ? 'Creating account…' : 'Register' }}
          </button>
        </form>
        <p class="text-center mt-3 mb-0 small">
          Already have an account?
          <router-link :to="{ name: 'login' }">Sign in</router-link>
        </p>
      </div>
    </div>
  </div>
</template>
