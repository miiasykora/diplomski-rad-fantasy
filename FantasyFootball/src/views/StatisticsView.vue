<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Analitičke Statistike</h1>
      <p class="page-subtitle">Detaljan pregled najboljih izvođača HNL-a po raznim metrikama.</p>
    </div>


    <div class="grid-4" style="margin-bottom: 32px;" v-if="team.allPlayers.length">
      <div class="stat-card">
        <div class="stat-label">Najviše golova</div>
        <div class="stat-value">{{ gol(topGoalscorer) }}</div>
        <div class="stat-sub">{{ topGoalscorer?.ime || topGoalscorer?.name }} ({{ topGoalscorer?.klub || topGoalscorer?.club }})</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Najviše asistencija</div>
        <div class="stat-value blue">{{ ast(topAssister) }}</div>
        <div class="stat-sub">{{ topAssister?.ime || topAssister?.name }} ({{ topAssister?.klub || topAssister?.club }})</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Najbolja forma</div>
        <div class="stat-value green">{{ form(topForm) }}</div>
        <div class="stat-sub">{{ topForm?.ime || topForm?.name }} ({{ topForm?.klub || topForm?.club }})</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Ukupno bodova (MAX)</div>
        <div class="stat-value gold">{{ pts(topPoints) }}</div>
        <div class="stat-sub">{{ topPoints?.ime || topPoints?.name }} ({{ topPoints?.klub || topPoints?.club }})</div>
      </div>
    </div>
    <div class="grid-4" style="margin-bottom: 32px;" v-else>
      <div class="stat-card" v-for="i in 4" :key="i">
        <div class="stat-label">Učitavanje...</div>
        <div class="stat-value" style="color:var(--text-muted)">-</div>
      </div>
    </div>

    <div class="stats-grid">

      <div class="card">
        <div class="section-title">Top 10 Igrača po bodovima</div>
        <div class="stats-list">
          <div v-for="(p, idx) in sortedByPoints" :key="p.id" class="stats-row">
            <span class="sr-rank">{{ idx + 1 }}</span>
            <div class="sr-info">
              <div class="sr-name">{{ p.ime || p.name }}</div>
              <div class="sr-club">{{ p.klub || p.club }} | {{ p.pozicija || p.position }}</div>
            </div>
            <div class="sr-bar-container">
              <div class="sr-bar" :style="{ width: pts(topPoints) ? (pts(p) / pts(topPoints) * 100) + '%' : '0%' }"></div>
            </div>
            <span class="sr-val">{{ pts(p) }}</span>
          </div>
        </div>
      </div>


      <div class="card">
        <div class="section-title">Efikasnost (Bodovi/Milijun)</div>
        <p class="card-desc">Koji su igrači najisplativiji s obzirom na njihovu cijenu?</p>
        <div class="stats-list" style="margin-top: 20px;">
          <div v-for="p in efficiencyList" :key="p.id" class="stats-row">
            <div class="sr-info">
              <div class="sr-name">{{ p.ime || p.name }}</div>
              <div class="sr-club">{{ p.klub || p.club }} ({{ price(p) }}M)</div>
            </div>
            <div class="sr-val-box">
              <div class="sr-val-main">{{ (pts(p) / price(p)).toFixed(1) }}</div>
              <div class="sr-val-sub">pts/€</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { useTeamStore } from '@/stores/team'

const team = useTeamStore()

onMounted(() => { if (!team.allPlayers.length) team.fetchAllPlayers() })

const pts  = p => p.ukupni_bodovi  ?? p.points  ?? 0
const gol  = p => p.golovi         ?? p.goals   ?? 0
const ast  = p => p.asistencije    ?? p.assists ?? 0
const form = p => p.forma          ?? p.form    ?? 0
const price= p => parseFloat(p.cijena ?? p.price ?? 1)

const sortedByPoints = computed(() => [...team.allPlayers].sort((a,b) => pts(b) - pts(a)).slice(0, 10))
const topPoints      = computed(() => sortedByPoints.value[0])
const topGoalscorer  = computed(() => [...team.allPlayers].sort((a,b) => gol(b)  - gol(a))[0])
const topAssister    = computed(() => [...team.allPlayers].sort((a,b) => ast(b)  - ast(a))[0])
const topForm        = computed(() => [...team.allPlayers].sort((a,b) => form(b) - form(a))[0])

const efficiencyList = computed(() =>
  [...team.allPlayers]
    .sort((a,b) => (pts(b) / price(b)) - (pts(a) / price(a)))
    .slice(0, 8)
)
</script>

<style scoped>
.stats-grid {
  display: grid;
  grid-template-columns: 1.5fr 1fr;
  gap: 24px;
}

@media (max-width: 900px) {
  .stats-grid { grid-template-columns: 1fr; }
}

.card-desc { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 4px; }

.stats-list { display: flex; flex-direction: column; gap: 14px; }
.stats-row { display: flex; align-items: center; gap: 12px; }

.sr-rank {
  width: 24px;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--text-muted);
}

.sr-info { flex: 1; min-width: 0; }
.sr-name { font-weight: 600; color: var(--text-primary); font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sr-club { font-size: 0.75rem; color: var(--text-muted); }

.sr-bar-container { flex: 2; height: 6px; background: rgba(255,255,255,0.05); border-radius: 999px; overflow: hidden; }
.sr-bar { height: 100%; background: linear-gradient(90deg, var(--accent-green), var(--accent-blue)); border-radius: 999px; }

.sr-val { font-family: 'Outfit', sans-serif; font-weight: 700; color: var(--accent-green); width: 40px; text-align: right; }

.sr-val-box { text-align: right; }
.sr-val-main { font-family: 'Outfit', sans-serif; font-size: 1.25rem; font-weight: 800; color: var(--accent-gold); line-height: 1; }
.sr-val-sub { font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase; margin-top: 2px; }
</style>
