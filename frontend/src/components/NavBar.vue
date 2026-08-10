<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { usePresenceStore } from '../stores/presence'

const router = useRouter()
const authStore = useAuthStore()
const presenceStore = usePresenceStore()

async function handleLogout() {
  presenceStore.stopHeartbeat()
  await authStore.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
      <router-link class="navbar-brand" :to="{ name: 'chat' }">
        <i class="bi bi-chat-dots me-2"></i>Chat
      </router-link>
      <div class="d-flex align-items-center gap-3 ms-auto">
        <span v-if="authStore.user" class="text-light small">{{ authStore.user.name }}</span>
        <button class="btn btn-outline-light btn-sm" @click="handleLogout">Logout</button>
      </div>
    </div>
  </nav>
</template>
