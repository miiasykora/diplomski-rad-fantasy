import { defineStore } from 'pinia'
import api from '@/api'

const FORMATION = {
  '4-3-3': { GK: 1, DEF: 4, MID: 3, FWD: 3 },
  '4-4-2': { GK: 1, DEF: 4, MID: 4, FWD: 2 },
  '3-5-2': { GK: 1, DEF: 3, MID: 5, FWD: 2 },
  '4-5-1': { GK: 1, DEF: 4, MID: 5, FWD: 1 },
  '3-4-3': { GK: 1, DEF: 3, MID: 4, FWD: 3 },
}

export const useTeamStore = defineStore('team', {
  state: () => ({
    allPlayers:   [],
    myTeam:       [],
    budget:       100,
    formation:    '4-3-3',
    captain:      0,
    viceCaptain:  0,
    weeklyPoints:       0,
    totalPoints:        0,
    transfersThisWeek:  0,
    freeTransfer:       true,
    loading:            false,
    error:              null,
  }),

  getters: {
    teamValue:       (state) => state.myTeam.reduce((s, p) => s + parseFloat(p.cijena || p.price || 0), 0),
    teamCount:       (state) => state.myTeam.length,
    isComplete:      (state) => state.myTeam.length === 11,
    byPosition:      (state) => (pos) => state.myTeam.filter(p => (p.pozicija || p.position) === pos),
    formationConfig: (state) => FORMATION[state.formation] || FORMATION['4-3-3'],
    formations:      () => Object.keys(FORMATION),
    availableBudget: (state) => {
      const spent = state.myTeam.reduce((s, p) => s + parseFloat(p.cijena || p.price || 0), 0)
      return Math.round((100 - spent) * 10) / 10
    },
  },

  actions: {
    async fetchMomcad() {
      this.loading = true
      try {
        const { data } = await api.get('/api/momcad')
        const m = data.momcad
        this.myTeam             = data.igraci || []
        this.formation          = m.formacija || '4-3-3'
        this.captain            = m.kapetan_id || 0
        this.viceCaptain        = m.zam_kapetan_id || 0
        this.transfersThisWeek  = data.transferi_ovaj_tjedan ?? 0
        this.freeTransfer       = data.besplatni_transfer ?? true
      } catch (e) {
        this.error = e.response?.data?.greska || 'Greška pri dohvatu momčadi'
      } finally {
        this.loading = false
      }
    },

    async fetchAllPlayers(filters = {}) {
      this.loading = true
      try {
        const params = new URLSearchParams(filters).toString()
        const { data } = await api.get(`/api/igraci?${params}`)
        this.allPlayers = data
      } catch (e) {
        this.error = e.response?.data?.greska || 'Greška pri dohvatu igrača'
      } finally {
        this.loading = false
      }
    },

    async addPlayer(player) {
      const { data } = await api.post('/api/momcad/dodaj', { igrac_id: player.id })
      this.myTeam = data.igraci
    },

    async removePlayer(playerId) {
      await api.post('/api/momcad/ukloni', { igrac_id: playerId })
      this.myTeam      = this.myTeam.filter(p => p.id !== playerId)
      if (this.captain     === playerId) this.captain = 0
      if (this.viceCaptain === playerId) this.viceCaptain = 0
    },

    async setCaptain(playerId) {
      const zam = this.viceCaptain === playerId ? this.captain : this.viceCaptain
      await api.post('/api/momcad/kapetan', { kapetan_id: playerId, zam_kapetan_id: zam })
      this.captain     = playerId
      this.viceCaptain = zam
    },

    async setViceCaptain(playerId) {
      const kap = this.captain === playerId ? this.viceCaptain : this.captain
      await api.post('/api/momcad/kapetan', { kapetan_id: kap, zam_kapetan_id: playerId })
      this.captain     = kap
      this.viceCaptain = playerId
    },

    async setFormation(formacija) {
      await api.post('/api/momcad/formacija', { formacija })
      this.formation   = formacija
      this.myTeam      = []
      this.captain     = 0
      this.viceCaptain = 0
    },

    async autoFillTeam() {
      this.loading = true
      try {
        const { data } = await api.post('/api/momcad/auto')
        this.myTeam = data.igraci
        await this.fetchMomcad()
      } finally {
        this.loading = false
      }
    },

    async transfer(prodajId, kupiId) {
      const { data } = await api.post('/api/transfer', { prodaj_id: prodajId, kupi_id: kupiId })
      await this.fetchMomcad()
      return data.oduzeti_bodovi
    },
  }
})
