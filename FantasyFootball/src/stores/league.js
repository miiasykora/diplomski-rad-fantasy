import { defineStore } from 'pinia'
import api from '@/api'

export const useLeagueStore = defineStore('league', {
  state: () => ({
    lige:             [],
    selectedLigaId:   null,
    standings:        [],
    matches:          [],
    currentGameweek:  1,
    topIgraci:        [],
    loading:          false,
    error:            null,
  }),

  getters: {
    recentMatches:   (state) => state.matches.filter(m => m.status === 'odigrana').slice(-3),
    upcomingMatches: (state) => state.matches.filter(m => m.status === 'nadolazeca'),
    topScorers:      (state) => [...state.standings].sort((a, b) => b.ukupni_bodovi - a.ukupni_bodovi).slice(0, 5),
    selectedLiga:    (state) => state.lige.find(l => l.id === state.selectedLigaId) || null,
    ligaStandings:   (state) => (state.lige.find(l => l.id === state.selectedLigaId)?.ljestvica) || [],
  },

  actions: {
    async fetchDashboard() {
      this.loading = true
      try {
        const { data } = await api.get('/api/dashboard')
        this.standings       = data.ljestvica   || []
        this.matches         = data.utakmice    || []
        this.topIgraci       = data.top_igraci  || []
        this.currentGameweek = data.kolo?.id    || 1
        return data
      } catch (e) {
        this.error = e.response?.data?.greska || 'Greška pri dohvatu dashboarda'
        return null
      } finally {
        this.loading = false
      }
    },

    async fetchLiga() {
      this.loading = true
      try {
        const { data } = await api.get('/api/liga')
        this.lige = data.lige || []
        if (!this.selectedLigaId || !this.lige.some(l => l.id === this.selectedLigaId)) {
          this.selectedLigaId = this.lige[0]?.id ?? null
        }
      } catch (e) {
        this.error = e.response?.data?.greska || 'Greška pri dohvatu lige'
      } finally {
        this.loading = false
      }
    },

    selectLiga(id) {
      this.selectedLigaId = id
    },

    async kreirajLigu(naziv) {
      const { data } = await api.post('/api/liga/kreiraj', { naziv })
      await this.fetchLiga()
      const nova = this.lige.find(l => l.kod === data.kod)
      if (nova) this.selectedLigaId = nova.id
      return data.kod
    },

    async pridruziseLigi(kod) {
      await api.post('/api/liga/pridruzise', { kod })
      await this.fetchLiga()
      const nova = this.lige.find(l => l.kod === kod)
      if (nova) this.selectedLigaId = nova.id
    },
  }
})
