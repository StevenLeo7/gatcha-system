import { defineStore } from 'pinia'
import api from '../services/api'

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: JSON.parse(localStorage.getItem('user') || 'null'),
        token: localStorage.getItem('token') || null,
    }),

    actions: {
    async register(payload) {
        const { data } = await api.post('/register', payload)
        this.setSession(data.user, data.token)
    },

    async login(payload) {
        const { data } = await api.post('/login', payload)
        this.setSession(data.user, data.token)
    },

    async logout() {
        await api.post('/logout')
        this.clearSession()
    },

    async fetchProfile() {
        const { data } = await api.get('/user/profile')
        this.user = data
        localStorage.setItem('user', JSON.stringify(data))
        return data
    },

    setSession(user, token) {
        this.user = user
        this.token = token
        localStorage.setItem('user', JSON.stringify(user))
        localStorage.setItem('token', token)
    },

    clearSession() {
        this.user = null
        this.token = null
        localStorage.removeItem('user')
        localStorage.removeItem('token')
    },
  },
})