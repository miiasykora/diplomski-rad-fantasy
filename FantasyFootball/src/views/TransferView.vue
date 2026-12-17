<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Tržište igrača</h1>
        <p class="page-subtitle">
          Budžet: <strong style="color:var(--accent-green)">{{ team.availableBudget }}M</strong> preostalo
          · Momčad: {{ team.teamCount }}/11
        </p>
      </div>
      <button
        class="btn"
        :class="transferMode ? 'btn-danger' : 'btn-primary'"
        @click="toggleTransferMode"
        v-if="team.isComplete"
      >
        {{ transferMode ? '✕ Izađi iz moda transfera' : '⇄ Mod transfera' }}
      </button>
    </div>

    <div v-if="transferMode" class="transfer-banner" :class="team.freeTransfer ? 'banner-free' : 'banner-paid'">
      <template v-if="team.freeTransfer">
        <span class="banner-icon">✓</span>
        Besplatni transfer dostupan ovaj tjedan
      </template>
      <template v-else>
        <span class="banner-icon">!</span>
        Svaki daljnji transfer košta <strong>-4 boda</strong>
        ({{ team.transfersThisWeek }} transfer{{ team.transfersThisWeek > 1 ? 'a' : '' }} ovaj tjedan)
      </template>
    </div>

    <div v-if="transferMode" class="transfer-layout">
      <div class="team-sidebar card">
        <h3 class="sidebar-title">Moja momčad - odaberi za prodaju</h3>
        <div
          v-for="p in team.myTeam"
          :key="p.id"
          class="sidebar-player"
          :class="{ selected: selectedForSale?.id === p.id }"
          @click="selectForSale(p)"
        >
          <span class="badge" :class="posBadge(p.pozicija || p.position)">{{ p.pozicija || p.position }}</span>
          <span class="sidebar-name">{{ p.ime || p.name }}</span>
          <span class="sidebar-price">{{ p.cijena ?? p.price }}M</span>
        </div>
        <p v-if="!selectedForSale" class="sidebar-hint">Klikni igrača kojeg želiš prodati</p>
        <div v-else class="sidebar-selected-info">
          <strong>{{ selectedForSale.ime || selectedForSale.name }}</strong> odabran za prodaju
          <button class="btn btn-sm btn-secondary" style="margin-top:8px;width:100%;" @click="selectedForSale = null">Poništi</button>
        </div>
      </div>

      <div class="market-area">
        <div class="filters-bar card" style="margin-bottom:20px;">
          <div class="filters-inner">
            <input v-model="search" type="text" class="form-input" placeholder="Pretraži igrača..." style="max-width:280px;" />
            <div class="filter-group">
              <button
                class="btn btn-sm"
                v-for="pos in ['SVE', 'GK', 'DEF', 'MID', 'FWD']"
                :key="pos"
                :class="filterPos === pos ? 'btn-primary' : 'btn-secondary'"
                @click="filterPos = pos"
              >{{ pos }}</button>
            </div>
            <select v-model="sortBy" class="form-select" style="width:auto;min-width:160px;">
              <option value="points">Sortiraj: Bodovi</option>
              <option value="price">Sortiraj: Cijena</option>
              <option value="form">Sortiraj: Forma</option>
              <option value="goals">Sortiraj: Golovi</option>
              <option value="assists">Sortiraj: Asistencije</option>
            </select>
          </div>
        </div>

        <div class="alert alert-error" v-if="error" style="margin-bottom:16px;">{{ error }}</div>
        <div class="alert alert-success" v-if="success" style="margin-bottom:16px;">{{ success }}</div>

        <div v-if="!selectedForSale" class="empty-state">
          <div class="icon">⇄</div>
          <h3>Odaberi igrača za prodaju</h3>
          <p>Klikni igrača u bočnoj traci da bi vidio dostupne zamjene</p>
        </div>

        <div v-else class="players-grid">
          <div
            class="player-tile"
            v-for="p in transferCandidates"
            :key="p.id"
          >
            <div class="pt-header">
              <span class="badge" :class="posBadge(p.pozicija || p.position)">{{ p.pozicija || p.position }}</span>
              <span class="pt-form" :class="formClass(p.forma ?? p.form)">Forma {{ p.forma ?? p.form }}</span>
            </div>
            <div class="pt-name">{{ p.ime || p.name }}</div>
            <div class="pt-club">{{ p.klub || p.club }}</div>
            <div class="pt-stats">
              <div class="pt-stat">
                <div class="pt-stat-val" style="color:var(--accent-green)">{{ p.ukupni_bodovi ?? p.points }}</div>
                <div class="pt-stat-lbl">pts</div>
              </div>
              <div class="pt-stat">
                <div class="pt-stat-val">{{ p.golovi ?? p.goals }}</div>
                <div class="pt-stat-lbl">gol</div>
              </div>
              <div class="pt-stat">
                <div class="pt-stat-val">{{ p.asistencije ?? p.assists }}</div>
                <div class="pt-stat-lbl">ast</div>
              </div>
              <div class="pt-stat">
                <div class="pt-stat-val">{{ price(p) }}M</div>
                <div class="pt-stat-lbl">cijena</div>
              </div>
            </div>
            <div class="pt-footer">
              <span class="pt-price">{{ price(p) }}M</span>
              <button
                class="btn btn-sm btn-primary"
                :disabled="!canAffordSwap(p)"
                @click="doTransfer(p)"
              >
                {{ canAffordSwap(p) ? 'Zamijeni' : 'Preskup' }}
              </button>
            </div>
          </div>
          <div class="empty-state" v-if="transferCandidates.length === 0">
            <div class="icon">--</div>
            <h3>Nema dostupnih zamjena</h3>
            <p>Nema igrača iste pozicije koji odgovaraju uvjetima</p>
          </div>
        </div>
      </div>
    </div>

    <template v-else>
      <div class="filters-bar card" style="margin-bottom:20px;">
        <div class="filters-inner">
          <input v-model="search" type="text" class="form-input" placeholder="Pretraži igrača..." style="max-width:280px;" />
          <div class="filter-group">
            <button
              class="btn btn-sm"
              v-for="pos in ['SVE', 'GK', 'DEF', 'MID', 'FWD']"
              :key="pos"
              :class="filterPos === pos ? 'btn-primary' : 'btn-secondary'"
              @click="filterPos = pos"
            >{{ pos }}</button>
          </div>
          <select v-model="sortBy" class="form-select" style="width:auto;min-width:160px;">
            <option value="points">Sortiraj: Bodovi</option>
            <option value="price">Sortiraj: Cijena</option>
            <option value="form">Sortiraj: Forma</option>
            <option value="goals">Sortiraj: Golovi</option>
            <option value="assists">Sortiraj: Asistencije</option>
          </select>
        </div>
      </div>

      <div class="alert alert-error" v-if="error" style="margin-bottom:16px;">{{ error }}</div>
      <div class="alert alert-success" v-if="success" style="margin-bottom:16px;">{{ success }}</div>

      <div class="players-grid">
        <div
          class="player-tile"
          v-for="p in filteredPlayers"
          :key="p.id"
          :class="{ 'in-team': isInTeam(p.id) }"
        >
          <div class="pt-header">
            <span class="badge" :class="posBadge(p.pozicija || p.position)">{{ p.pozicija || p.position }}</span>
            <span class="pt-form" :class="formClass(p.forma ?? p.form)">Forma {{ p.forma ?? p.form }}</span>
          </div>
          <div class="pt-name">{{ p.ime || p.name }}</div>
          <div class="pt-club">{{ p.klub || p.club }}</div>

          <div class="pt-stats">
            <div class="pt-stat">
              <div class="pt-stat-val" style="color:var(--accent-green)">{{ p.ukupni_bodovi ?? p.points }}</div>
              <div class="pt-stat-lbl">pts</div>
            </div>
            <div class="pt-stat">
              <div class="pt-stat-val">{{ p.golovi ?? p.goals }}</div>
              <div class="pt-stat-lbl">gol</div>
            </div>
            <div class="pt-stat">
              <div class="pt-stat-val">{{ p.asistencije ?? p.assists }}</div>
              <div class="pt-stat-lbl">ast</div>
            </div>
            <div class="pt-stat">
              <div class="pt-stat-val" v-if="(p.pozicija||p.position) === 'GK' || (p.pozicija||p.position) === 'DEF'">{{ p.ciste_mreze ?? p.cleanSheets }}</div>
              <div class="pt-stat-val" v-else>{{ Math.round((p.odigrane_minute ?? p.minutesPlayed ?? 0) / 90) }}</div>
              <div class="pt-stat-lbl" v-if="(p.pozicija||p.position) === 'GK' || (p.pozicija||p.position) === 'DEF'">CS</div>
              <div class="pt-stat-lbl" v-else>utk</div>
            </div>
          </div>

          <div class="pt-footer">
            <span class="pt-price">{{ p.cijena ?? p.price }}M</span>
            <button
              class="btn btn-sm"
              :class="isInTeam(p.id) ? 'btn-danger' : 'btn-primary'"
              @click="togglePlayer(p)"
            >
              {{ isInTeam(p.id) ? 'Ukloni' : 'Dodaj' }}
            </button>
          </div>
        </div>
      </div>

      <div class="empty-state" v-if="filteredPlayers.length === 0">
        <div class="icon">--</div>
        <h3>Nema rezultata</h3>
        <p>Pokušaj s drugim filtrom ili pretragom</p>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useTeamStore } from '@/stores/team'

const team = useTeamStore()
const search        = ref('')
const filterPos     = ref('SVE')
const sortBy        = ref('points')
const error         = ref('')
const success       = ref('')
const transferMode  = ref(false)
const selectedForSale = ref(null)

const pts   = p => p.ukupni_bodovi ?? p.points    ?? 0
const price = p => parseFloat(p.cijena ?? p.price  ?? 1)
const frm   = p => p.forma         ?? p.form       ?? 0
const goals = p => p.golovi        ?? p.goals      ?? 0
const assts = p => p.asistencije   ?? p.assists    ?? 0

const sortVal = { points: pts, price, form: frm, goals, assists: assts }

onMounted(async () => {
  await Promise.all([team.fetchAllPlayers(), team.fetchMomcad()])
})

watch([filterPos, sortBy], () => {
  const filters = { sort: sortBy.value }
  if (filterPos.value !== 'SVE') filters.pozicija = filterPos.value
  if (search.value) filters.q = search.value
  team.fetchAllPlayers(filters)
})

const filteredPlayers = computed(() => {
  let players = [...team.allPlayers]
  if (filterPos.value !== 'SVE') players = players.filter(p => (p.pozicija || p.position) === filterPos.value)
  if (search.value) {
    const q = search.value.toLowerCase()
    players = players.filter(p =>
      (p.ime || p.name || '').toLowerCase().includes(q) ||
      (p.klub || p.club || '').toLowerCase().includes(q)
    )
  }
  const fn = sortVal[sortBy.value] ?? pts
  players.sort((a, b) => fn(b) - fn(a))
  return players
})

const transferCandidates = computed(() => {
  if (!selectedForSale.value) return []
  const pos = selectedForSale.value.pozicija || selectedForSale.value.position
  let players = team.allPlayers.filter(p => {
    if (isInTeam(p.id)) return false
    if ((p.pozicija || p.position) !== pos) return false
    return true
  })
  if (search.value) {
    const q = search.value.toLowerCase()
    players = players.filter(p =>
      (p.ime || p.name || '').toLowerCase().includes(q) ||
      (p.klub || p.club || '').toLowerCase().includes(q)
    )
  }
  const fn = sortVal[sortBy.value] ?? pts
  players.sort((a, b) => fn(b) - fn(a))
  return players
})

function isInTeam(id) { return team.myTeam.some(p => p.id === id) }

function canAffordSwap(newPlayer) {
  if (!selectedForSale.value) return false
  const currentPrice = price(selectedForSale.value)
  const newPrice = price(newPlayer)
  return team.availableBudget + currentPrice >= newPrice
}

function toggleTransferMode() {
  transferMode.value = !transferMode.value
  selectedForSale.value = null
  error.value = ''
  success.value = ''
}

function selectForSale(p) {
  selectedForSale.value = selectedForSale.value?.id === p.id ? null : p
  error.value = ''
  success.value = ''
}

async function doTransfer(newPlayer) {
  error.value = ''
  success.value = ''
  try {
    const penaltyPts = await team.transfer(selectedForSale.value.id, newPlayer.id)
    const nameOut = selectedForSale.value.ime || selectedForSale.value.name
    const nameIn  = newPlayer.ime || newPlayer.name
    success.value = `✓ ${nameOut} → ${nameIn}`
    if (penaltyPts) success.value += ` (kazna: -${penaltyPts} boda)`
    selectedForSale.value = null
  } catch (e) {
    error.value = e.response?.data?.greska || e.message
  }
  setTimeout(() => { error.value = ''; success.value = '' }, 4000)
}

async function togglePlayer(p) {
  error.value = ''
  success.value = ''
  const name = p.ime || p.name
  try {
    if (isInTeam(p.id)) {
      await team.removePlayer(p.id)
      success.value = `${name} uklonjen iz momčadi`
    } else {
      await team.addPlayer(p)
      success.value = `${name} dodan u momčad`
    }
  } catch(e) {
    error.value = e.response?.data?.greska || e.message
  }
  setTimeout(() => { error.value = ''; success.value = '' }, 3500)
}

function posBadge(pos) {
  return { GK: 'pos-gk-bg', DEF: 'pos-def-bg', MID: 'pos-mid-bg', FWD: 'pos-fwd-bg' }[pos]
}

function formClass(form) {
  if (form >= 8.5) return 'form-hot'
  if (form >= 7)   return 'form-good'
  return 'form-avg'
}
</script>

<style scoped>
.transfer-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 20px;
  border-radius: var(--radius-lg);
  font-size: 0.9rem;
  font-weight: 600;
  margin-bottom: 20px;
}
.banner-free  { background: rgba(0,208,132,0.12); color: var(--accent-green); border: 1px solid rgba(0,208,132,0.3); }
.banner-paid  { background: rgba(239,68,68,0.1);  color: #ef4444;             border: 1px solid rgba(239,68,68,0.25); }
.banner-icon  { font-size: 1.1rem; }

.transfer-layout {
  display: grid;
  grid-template-columns: 260px 1fr;
  gap: 20px;
  align-items: start;
}

.team-sidebar {
  padding: 16px;
  position: sticky;
  top: 80px;
}
.sidebar-title {
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.06em;
  margin-bottom: 12px;
}
.sidebar-player {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  border-radius: var(--radius-md);
  cursor: pointer;
  transition: background var(--transition);
  margin-bottom: 4px;
}
.sidebar-player:hover     { background: rgba(255,255,255,0.05); }
.sidebar-player.selected  { background: rgba(0,208,132,0.1); border: 1px solid rgba(0,208,132,0.3); }
.sidebar-name  { flex: 1; font-size: 0.85rem; font-weight: 600; color: var(--text-primary); }
.sidebar-price { font-size: 0.8rem; color: var(--accent-gold); font-weight: 700; }
.sidebar-hint  { font-size: 0.78rem; color: var(--text-muted); margin-top: 12px; text-align: center; }
.sidebar-selected-info { margin-top: 12px; padding: 10px; background: rgba(0,208,132,0.08); border-radius: var(--radius-md); font-size: 0.82rem; color: var(--text-secondary); text-align: center; }

.filters-bar  { padding: 16px 20px; }
.filters-inner { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.filter-group  { display: flex; gap: 6px; flex-wrap: wrap; }

.players-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

.player-tile {
  background: var(--bg-card);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-lg);
  padding: 18px 16px 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  transition: all var(--transition);
}
.player-tile:hover { border-color: rgba(255,255,255,0.12); transform: translateY(-3px); box-shadow: var(--shadow-card); }
.player-tile.in-team { border-color: var(--border-accent); background: rgba(0,208,132,0.04); }

.pt-header { display: flex; justify-content: space-between; align-items: center; }
.pt-form   { font-size: 0.7rem; font-weight: 600; padding: 2px 8px; border-radius: 999px; }
.form-hot  { background: rgba(239,68,68,0.15); color: #ef4444; }
.form-good { background: rgba(0,208,132,0.12); color: var(--accent-green); }
.form-avg  { background: rgba(148,163,184,0.1); color: var(--text-secondary); }

.pt-name   { font-weight: 700; color: var(--text-primary); font-size: 0.95rem; line-height: 1.3; }
.pt-club   { font-size: 0.78rem; color: var(--text-muted); }

.pt-stats  { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; padding: 10px 0; border-top: 1px solid var(--border-subtle); border-bottom: 1px solid var(--border-subtle); }
.pt-stat   { text-align: center; }
.pt-stat-val { font-weight: 700; font-size: 0.9rem; color: var(--text-primary); }
.pt-stat-lbl { font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }

.pt-footer { display: flex; align-items: center; justify-content: space-between; }
.pt-price  { font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 800; color: var(--accent-gold); }

@media (max-width: 768px) {
  .transfer-layout {
    grid-template-columns: 1fr;
  }
  .team-sidebar {
    position: static;
  }
  .players-grid {
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  }
}
</style>
