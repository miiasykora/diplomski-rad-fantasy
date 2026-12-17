import { defineStore } from 'pinia'
import api from '@/api'

function ls(key) {
  const v = localStorage.getItem(key)
  return (v === null || v === 'undefined' || v === '') ? null : v
}

function lsJSON(key) {
  const v = ls(key)
  if (!v) return null
  try { return JSON.parse(v) } catch { return null }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user:  lsJSON('ff_user'),
    token: ls('ff_token')
  }),

  getters: {
    isLoggedIn:  (state) => !!state.token,
    currentUser: (state) => state.user,
    isAdmin:     (state) => state.user?.uloga === 'admin'
  },

  actions: {
    async login(email, lozinka) {
      const { data } = await api.post('/api/auth/login', { email, lozinka })
      this._setSession(data)
    },

    async register(ime, email, lozinka, naziv_momcadi) {
      const { data } = await api.post('/api/auth/register', { ime, email, lozinka, naziv_momcadi })
      this._setSession(data)
    },

    async logout() {
      try { await api.post('/api/auth/logout') } catch {}
      this._clearSession()
    },

    _setSession({ token, korisnik } = {}) {
      this.token = token ?? null
      this.user  = korisnik ?? null
      if (token) localStorage.setItem('ff_token', token)
      else localStorage.removeItem('ff_token')
      if (korisnik) localStorage.setItem('ff_user', JSON.stringify(korisnik))
      else localStorage.removeItem('ff_user')
    },

    _clearSession() {
      this.token = null
      this.user  = null
      localStorage.removeItem('ff_token')
      localStorage.removeItem('ff_user')
    }
  }
})
