import { defineStore } from 'pinia'
import api from '../api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    loggedin: false,
    username: null,
    checked: false
  }),
  actions: {
    async check() {
      const { data } = await api.get('/auth/me')
      this.loggedin = data.loggedin
      this.username = data.username || null
      this.checked = true
    },
    async login(username, password) {
      const { data } = await api.post('/auth/login', { username, password })
      this.loggedin = true
      this.username = data.username
    },
    async logout() {
      await api.post('/auth/logout')
      this.loggedin = false
      this.username = null
    }
  }
})
