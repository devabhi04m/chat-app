import { defineStore } from 'pinia'
import api from '../services/api'
import { getEcho } from '../services/echo'

export const useConversationsStore = defineStore('conversations', {
  state: () => ({
    conversations: [],
    activeConversationId: null,
    messages: [],
    typingUsers: {},
    loading: false,
    subscribedChannel: null,
    currentUserId: null,
  }),

  actions: {
    async fetchConversations() {
      this.loading = true
      try {
        const { data } = await api.get('/conversations')
        this.conversations = data.data
      } finally {
        this.loading = false
      }
    },

    async startConversation(payload) {
      const { data } = await api.post('/conversations', payload)
      this.conversations.unshift(data.data)
      return data.data
    },

    async openConversation(id) {
      this.activeConversationId = id
      this.messages = []
      this.unsubscribe()

      const { data } = await api.get(`/conversations/${id}/messages`)
      this.messages = data.data

      await api.post(`/conversations/${id}/read`)

      this.subscribe(id)
    },

    subscribe(conversationId) {
      const echo = getEcho()
      this.subscribedChannel = echo.join(`conversation.${conversationId}`)
        .listen('.message.sent', (event) => {
          if (this.activeConversationId === conversationId) {
            this.messages.push(event.message)
          }
        })
        .listenForWhisper('typing', (payload) => {
          this.setTyping(conversationId, payload)
        })
    },

    unsubscribe() {
      if (this.activeConversationId) {
        getEcho().leave(`conversation.${this.activeConversationId}`)
      }
      this.subscribedChannel = null
    },

    setTyping(conversationId, { user_id: userId, name }) {
      this.typingUsers[conversationId] = this.typingUsers[conversationId] ?? {}
      this.typingUsers[conversationId][userId] = name
      setTimeout(() => {
        if (this.typingUsers[conversationId]) {
          delete this.typingUsers[conversationId][userId]
        }
      }, 3000)
    },

    async sendMessage(body) {
      const { data } = await api.post(`/conversations/${this.activeConversationId}/messages`, { body })
      this.messages.push(data.data)
    },

    notifyTyping() {
      this.subscribedChannel?.whisper('typing', {
        user_id: this.currentUserId,
      })
      api.post(`/conversations/${this.activeConversationId}/typing`).catch(() => {})
    },
  },
})
