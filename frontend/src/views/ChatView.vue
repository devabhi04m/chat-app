<script setup>
import { onMounted, onBeforeUnmount, ref, computed } from 'vue'
import { useConversationsStore } from '../stores/conversations'
import { useAuthStore } from '../stores/auth'
import { usePresenceStore } from '../stores/presence'
import api from '../services/api'
import NewConversationModal from '../components/NewConversationModal.vue'

const conversationsStore = useConversationsStore()
const authStore = useAuthStore()
const presenceStore = usePresenceStore()

const showModal = ref(false)
const messageInput = ref('')
const errorMessage = ref('')
let typingTimeout = null

onMounted(async () => {
  await authStore.fetchUser()
  conversationsStore.currentUserId = authStore.user.id
  presenceStore.startHeartbeat()
  await conversationsStore.fetchConversations()
})

onBeforeUnmount(() => {
  conversationsStore.unsubscribe()
  presenceStore.stopHeartbeat()
})

const activeConversation = computed(() =>
  conversationsStore.conversations.find((c) => c.id === conversationsStore.activeConversationId),
)

const typingNames = computed(() => {
  const typing = conversationsStore.typingUsers[conversationsStore.activeConversationId] ?? {}
  return Object.values(typing)
})

function otherParticipants(conversation) {
  return conversation.participants.filter((p) => p.id !== authStore.user?.id)
}

function conversationLabel(conversation) {
  if (conversation.name) return conversation.name
  const others = otherParticipants(conversation)
  return others.map((p) => p.name).join(', ') || 'Just you'
}

async function selectConversation(id) {
  await conversationsStore.openConversation(id)
}

async function handleStartConversation({ name, emails }) {
  errorMessage.value = ''
  try {
    const { data } = await api.get('/users', { params: { emails: emails.join(',') } })
    const users = data.data
    if (users.length === 0) {
      errorMessage.value = 'No matching users found for those emails.'
      return
    }
    const conversation = await conversationsStore.startConversation({
      name,
      participant_ids: users.map((u) => u.id),
    })
    showModal.value = false
    await selectConversation(conversation.id)
  } catch (err) {
    errorMessage.value = err.response?.data?.message ?? 'Could not start conversation.'
  }
}

async function handleSend() {
  if (!messageInput.value.trim()) return
  await conversationsStore.sendMessage(messageInput.value)
  messageInput.value = ''
}

function handleTyping() {
  clearTimeout(typingTimeout)
  typingTimeout = setTimeout(() => {
    conversationsStore.notifyTyping()
  }, 200)
}
</script>

<template>
  <div class="container-fluid">
    <div class="row" style="height: calc(100vh - 76px);">
      <aside class="col-md-4 col-lg-3 border-end p-0 d-flex flex-column">
        <div class="p-3 border-bottom">
          <button class="btn btn-primary w-100" @click="showModal = true">
            <i class="bi bi-plus-lg me-1"></i>New conversation
          </button>
        </div>
        <div class="flex-grow-1 overflow-auto">
          <button
            v-for="conversation in conversationsStore.conversations"
            :key="conversation.id"
            class="list-group-item list-group-item-action border-0 border-bottom w-100 text-start"
            :class="{ 'bg-light': conversation.id === conversationsStore.activeConversationId }"
            @click="selectConversation(conversation.id)"
          >
            <div class="d-flex justify-content-between align-items-center">
              <strong>{{ conversationLabel(conversation) }}</strong>
              <span
                v-if="!conversation.is_group"
                class="online-dot"
                :class="otherParticipants(conversation)[0]?.is_online ? 'online' : 'offline'"
              ></span>
            </div>
            <div class="text-muted small text-truncate">
              {{ conversation.latest_message?.body || 'No messages yet' }}
            </div>
          </button>
          <div v-if="conversationsStore.conversations.length === 0" class="p-3 text-muted small">
            No conversations yet.
          </div>
        </div>
      </aside>

      <main class="col-md-8 col-lg-9 d-flex flex-column p-0">
        <template v-if="activeConversation">
          <div class="border-bottom p-3">
            <strong>{{ conversationLabel(activeConversation) }}</strong>
          </div>
          <div class="flex-grow-1 overflow-auto p-3 d-flex flex-column gap-2">
            <div
              v-for="message in conversationsStore.messages"
              :key="message.id"
              class="d-flex flex-column"
              :class="message.user.id === authStore.user?.id ? 'align-items-end' : 'align-items-start'"
            >
              <div
                class="message-bubble"
                :class="message.user.id === authStore.user?.id ? 'bg-primary text-white' : 'bg-light'"
              >
                {{ message.body }}
              </div>
              <div class="text-muted small">{{ message.user.name }}</div>
            </div>
          </div>
          <div v-if="typingNames.length" class="px-3 small text-muted fst-italic">
            {{ typingNames.join(', ') }} typing…
          </div>
          <div class="border-top p-3">
            <form class="d-flex gap-2" @submit.prevent="handleSend">
              <input
                v-model="messageInput"
                type="text"
                class="form-control"
                placeholder="Type a message…"
                @input="handleTyping"
              />
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-send"></i>
              </button>
            </form>
          </div>
        </template>
        <div v-else class="d-flex align-items-center justify-content-center h-100 text-muted">
          Select a conversation to start chatting.
        </div>
      </main>
    </div>

    <NewConversationModal
      :show="showModal"
      @close="showModal = false"
      @submit="handleStartConversation"
    />
    <div v-if="errorMessage" class="position-fixed bottom-0 end-0 p-3">
      <div class="alert alert-danger">{{ errorMessage }}</div>
    </div>
  </div>
</template>
