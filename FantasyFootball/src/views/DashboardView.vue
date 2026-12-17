<template>
  <div class="page">

    <TransitionGroup name="toast" tag="div" class="toast-stack">
      <div v-for="t in toasts" :key="t.id" class="toast" :class="'toast-' + t.type">
        {{ t.msg }}
      </div>
    </TransitionGroup>

    <div class="page-header">
      <h1 class="page-title">
        Dobrodošao, <span class="highlight">{{ (auth.currentUser?.ime || auth.currentUser?.name || '').split(' ')[0] }}</span>
        <svg style="display:inline; vertical-align:middle; margin-left:8px;" xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 11V6a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v0"/><path d="M14 10V4a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v0"/><path d="M10 10.5V6a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v0"/><path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/></svg>
      </h1>
      <p class="page-subtitle">Kolo {{ league.currentGameweek }} · Fantasy HNL 2025/26</p>
    </div>


    <div class="grid-4" style="margin-bottom: 28px;">
      <div class="stat-card">
        <div class="stat-label">Tjedno bodovi</div>
        <div class="stat-value green">{{ dashData?.korisnik?.tjedni_bodovi || 0 }}</div>
        <div class="stat-sub">Kolo {{ league.currentGameweek }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Ukupni bodovi</div>
        <div class="stat-value">{{ dashData?.korisnik?.ukupni_bodovi || 0 }}</div>
        <div class="stat-sub">Rang u ligi</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Vrijednost momčadi</div>
        <div class="stat-value gold">{{ team.teamValue.toFixed(1) }}M</div>
        <div class="stat-sub">Budžet: {{ team.availableBudget }}M preostalo</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Igrači u momčadi</div>
        <div class="stat-value blue">{{ team.teamCount }}<small style="font-size:1.2rem">/11</small></div>
        <div class="stat-sub">{{ team.isComplete ? 'Momčad kompletna' : 'Odaberi igrače' }}</div>
      </div>
    </div>


    <div class="dash-grid">

      <div class="dash-left">

        <div class="card" style="margin-bottom: 20px;">
          <div class="section-title">
            <svg class="section-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Naredna kola
          </div>
          <div class="fixtures-list">
            <div class="fixture" v-for="match in league.upcomingMatches" :key="match.id">
              <div class="fixture-gw">GW{{ match.kolo_id }}</div>
              <div class="fixture-teams">
                <span class="fixture-home">{{ match.domacin }}</span>
                <span class="fixture-vs">VS</span>
                <span class="fixture-away">{{ match.gost }}</span>
              </div>
              <div class="fixture-date">{{ formatDate(match.datum) }}</div>
            </div>
          </div>
        </div>


        <div class="card">
          <div class="section-title">
            <svg class="section-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
            Zadnji rezultati
          </div>
          <div class="fixtures-list">
            <div class="fixture played" v-for="match in league.recentMatches" :key="match.id">
              <div class="fixture-gw">GW{{ match.kolo_id }}</div>
              <div class="fixture-teams">
                <span class="fixture-home">{{ match.domacin }}</span>
                <span class="fixture-score">{{ match.golovi_domacin }} - {{ match.golovi_gost }}</span>
                <span class="fixture-away">{{ match.gost }}</span>
              </div>
              <div class="fixture-date">{{ formatDate(match.datum) }}</div>
            </div>
          </div>
        </div>
      </div>


      <div class="dash-right">
        <div class="card">
          <div class="section-title">
            <svg class="section-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
            Ljestvica − Top 8
          </div>
          <div class="leaderboard">
            <div
              class="lb-row"
              v-for="(player, idx) in league.standings"
              :key="player.id"
              :class="{ 'lb-me': player.ja }"
            >
              <div class="lb-rank" :class="rankClass(idx + 1)">{{ idx + 1 }}</div>
              <div class="lb-info">
                <div class="lb-team">{{ player.naziv_momcadi || player.teamName }}</div>
                <div class="lb-name">{{ player.ime || player.name }}</div>
              </div>
              <div class="lb-pts">
                <div class="lb-total">{{ player.ukupni_bodovi ?? player.points }}</div>
                <div class="lb-weekly">+{{ player.tjedni_bodovi ?? player.weeklyPoints }} ovaj tjedan</div>
              </div>
            </div>
          </div>
        </div>


        <div class="card" style="margin-top: 20px;">
          <div class="section-title">
            <svg class="section-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
            Brze akcije
          </div>
          <div class="quick-actions">
            <RouterLink to="/moja-momcad" class="qa-btn">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
              <span>Upravljaj momčadi</span>
            </RouterLink>
            <RouterLink to="/triste" class="qa-btn">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 7 5-5 5 5"/><path d="M12 2v20"/><path d="m17 17-5 5-5-5"/></svg>
              <span>Tržište igrača</span>
            </RouterLink>
            <RouterLink to="/statistike" class="qa-btn">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
              <span>Statistike</span>
            </RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useTeamStore } from '@/stores/team'
import { useLeagueStore } from '@/stores/league'

const auth = useAuthStore()
const team = useTeamStore()
const league = useLeagueStore()

const dashData   = ref(null)
const toasts     = ref([])
let   pollTimer  = null
let   lastPoints = null

function showToast(msg, type = 'info') {
  const id = Date.now()
  toasts.value.push({ id, msg, type })
  setTimeout(() => { toasts.value = toasts.value.filter(t => t.id !== id) }, 5000)
}

async function loadDashboard() {
  const fresh = await league.fetchDashboard()
  if (!fresh) return

  if (lastPoints !== null && fresh.korisnik) {
    const newPts = fresh.korisnik.tjedni_bodovi ?? 0
    if (newPts > lastPoints) {
      showToast(`+${newPts - lastPoints} bodova! Tjedni ukupno: ${newPts}`, 'success')
    }
  }
  if (fresh.korisnik) lastPoints = fresh.korisnik.tjedni_bodovi ?? 0

  dashData.value = fresh
}

onMounted(async () => {
  await loadDashboard()
  await team.fetchMomcad()
  pollTimer = setInterval(loadDashboard, 30_000)
})

onUnmounted(() => {
  if (pollTimer) clearInterval(pollTimer)
})

function formatDate(dateStr) {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  return d.toLocaleDateString('hr-HR', { day: '2-digit', month: '2-digit' })
}

function rankClass(rank) {
  if (rank === 1) return 'gold'
  if (rank === 2) return 'silver'
  if (rank === 3) return 'bronze'
  return ''
}
</script>

<style scoped>
.toast-stack {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 8px;
  pointer-events: none;
}
.toast {
  padding: 12px 20px;
  border-radius: var(--radius-md);
  font-size: 0.88rem;
  font-weight: 600;
  max-width: 320px;
  box-shadow: 0 4px 24px rgba(0,0,0,0.35);
  pointer-events: auto;
}
.toast-success { background: rgba(0,208,132,0.95); color: #000; }
.toast-info    { background: rgba(30,41,59,0.97); color: var(--text-primary); border: 1px solid var(--border-subtle); }
.toast-error   { background: rgba(239,68,68,0.95); color: #fff; }

.toast-enter-active, .toast-leave-active { transition: all 0.35s ease; }
.toast-enter-from { opacity: 0; transform: translateX(60px); }
.toast-leave-to   { opacity: 0; transform: translateX(60px); }

.highlight { color: var(--accent-green); }

.section-title {
  display: flex;
  align-items: center;
  gap: 10px;
}

.section-icon {
  color: var(--accent-green);
  opacity: 0.8;
}
.dash-grid {
  display: grid;
  grid-template-columns: 1fr 380px;
  gap: 20px;
}

@media (max-width: 1024px) { .dash-grid { grid-template-columns: 1fr; } }


.fixtures-list { display: flex; flex-direction: column; gap: 12px; }

.fixture {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: rgba(255,255,255,0.02);
  border-radius: var(--radius-md);
  border: 1px solid var(--border-subtle);
}

.fixture.played { opacity: 0.75; }

.fixture-gw {
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  min-width: 36px;
}

.fixture-teams {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.875rem;
}

.fixture-home, .fixture-away {
  flex: 1;
  font-weight: 500;
  color: var(--text-primary);
}

.fixture-away { text-align: right; }

.fixture-vs {
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--text-muted);
  background: rgba(255,255,255,0.05);
  padding: 2px 8px;
  border-radius: 4px;
}

.fixture-score {
  font-size: 0.9rem;
  font-weight: 700;
  color: var(--accent-green);
  background: rgba(0,208,132,0.08);
  padding: 2px 10px;
  border-radius: 6px;
  white-space: nowrap;
}

.fixture-date {
  font-size: 0.75rem;
  color: var(--text-muted);
  min-width: 36px;
  text-align: right;
}


.leaderboard { display: flex; flex-direction: column; gap: 6px; }

.lb-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: var(--radius-md);
  transition: background var(--transition);
}

.lb-row:hover { background: rgba(255,255,255,0.03); }

.lb-me {
  background: rgba(0,208,132,0.06) !important;
  border: 1px solid rgba(0,208,132,0.2);
}

.lb-rank {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 700;
  background: rgba(255,255,255,0.05);
  color: var(--text-secondary);
  flex-shrink: 0;
}

.lb-rank.gold   { background: rgba(245,158,11,0.2); color: var(--accent-gold); }
.lb-rank.silver { background: rgba(148,163,184,0.2); color: #94a3b8; }
.lb-rank.bronze { background: rgba(180,120,60,0.2); color: #cd7f32; }

.lb-info { flex: 1; }
.lb-team { font-size: 0.875rem; font-weight: 600; color: var(--text-primary); }
.lb-name { font-size: 0.75rem; color: var(--text-muted); }

.lb-pts { text-align: right; }
.lb-total { font-family: 'Outfit', sans-serif; font-size: 1.1rem; font-weight: 700; color: var(--text-primary); }
.lb-weekly { font-size: 0.7rem; color: var(--accent-green); }


.quick-actions { display: flex; flex-direction: column; gap: 10px; }

.qa-btn {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 16px;
  background: rgba(255,255,255,0.03);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  text-decoration: none;
  color: var(--text-secondary);
  font-size: 0.9rem;
  font-weight: 500;
  transition: all var(--transition);
}

.qa-btn:hover {
  background: rgba(0,208,132,0.06);
  border-color: var(--border-accent);
  color: var(--text-primary);
}

.qa-icon { font-size: 1.2rem; }
</style>
