<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Privatne lige</h1>
      <p class="page-subtitle">Prati svoj napredak i natječi se s prijateljima.</p>
    </div>

    <div class="league-bar" v-if="league.lige.length">
      <label class="selector">
        <span>Liga:</span>
        <select :value="league.selectedLigaId" @change="league.selectLiga(Number($event.target.value))">
          <option v-for="l in league.lige" :key="l.id" :value="l.id">{{ l.naziv }}</option>
        </select>
      </label>
      <button class="btn btn-secondary btn-sm" @click="showAdd = !showAdd">
        {{ showAdd ? 'Zatvori' : '+ Nova / pridruži se' }}
      </button>
    </div>

    <div v-if="!league.lige.length || showAdd" class="no-league-state">
      <div class="card no-league-card">
        <h2 class="nl-title">{{ league.lige.length ? 'Dodaj ligu' : 'Nisi još u nijednoj ligi' }}</h2>
        <p class="nl-sub">Kreiraj vlastitu ligu ili se pridruži postojećoj s kodom.</p>

        <div class="nl-actions">
          <div class="nl-action-box">
            <h3>Kreiraj ligu</h3>
            <div class="form-group">
              <input v-model="novaLigaNaziv" type="text" class="form-input" placeholder="Naziv lige..." />
            </div>
            <button class="btn btn-primary btn-full" @click="kreirajLigu" :disabled="!novaLigaNaziv.trim() || actionLoading">
              {{ actionLoading ? 'Kreiranje...' : 'Kreiraj ligu' }}
            </button>
          </div>

          <div class="nl-divider">ILI</div>

          <div class="nl-action-box">
            <h3>Pridruži se ligi</h3>
            <div class="form-group">
              <input v-model="ligaKod" type="text" class="form-input" placeholder="Unesi kod (npr. AB12CD34)" style="text-transform:uppercase" />
            </div>
            <button class="btn btn-secondary btn-full" @click="pridruzise" :disabled="!ligaKod.trim() || actionLoading">
              {{ actionLoading ? 'Spajanje...' : 'Pridruži se' }}
            </button>
          </div>
        </div>

        <div class="alert alert-error" v-if="actionError" style="margin-top:16px;">{{ actionError }}</div>
      </div>
    </div>

    <div v-if="league.selectedLiga" class="league-layout">

      <div class="league-main">
        <div class="card">
          <div class="section-title">Ljestvica - {{ league.selectedLiga.naziv }}</div>
          <div class="table-wrapper">
            <table>
              <thead>
                <tr>
                  <th style="width: 60px;">Rang</th>
                  <th>Momčad / Menadžer</th>
                  <th style="text-align: center;">GW</th>
                  <th style="text-align: center;">Ukupno</th>
                  <th style="text-align: right;">Vrijednost</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(player, idx) in league.ligaStandings" :key="player.id" :class="{ 'highlight': player.ja }">
                  <td style="text-align: center;">
                    <span class="rank-circle" :class="getRankClass(idx + 1)">{{ idx + 1 }}</span>
                  </td>
                  <td>
                    <div class="team-info">
                      <div class="team-name">{{ player.naziv_momcadi || player.teamName }}</div>
                      <div class="manager-name">{{ player.ime || player.name }}</div>
                    </div>
                  </td>
                  <td style="text-align: center;">
                    <span class="gw-points">+{{ player.tjedni_bodovi ?? player.weeklyPoints ?? 0 }}</span>
                  </td>
                  <td style="text-align: center;">
                    <strong class="total-points">{{ player.ukupni_bodovi ?? player.points ?? 0 }}</strong>
                  </td>
                  <td style="text-align: right;">{{ player.vrijednost ?? player.value ?? '-' }}M</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="league-sidebar">
        <div class="card" style="margin-bottom: 20px;">
          <div class="section-title">Informacije o ligi</div>
          <div class="info-list">
            <div class="info-item">
              <span class="info-label">Naziv:</span>
              <span class="info-value">{{ league.selectedLiga.naziv || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Sudionika:</span>
              <span class="info-value">{{ league.ligaStandings.length }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Kod za ligu:</span>
              <span class="info-value code">{{ league.selectedLiga.kod || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Vlasnik:</span>
              <span class="info-value">{{ league.selectedLiga.vlasnik || '-' }}</span>
            </div>
          </div>
          <button class="btn btn-secondary btn-full btn-sm" style="margin-top: 16px;" @click="copyKod">
            Kopiraj pozivnicu
          </button>
          <div class="alert alert-success" v-if="copied" style="margin-top:8px;padding:8px 12px;font-size:0.8rem;">Kod kopiran!</div>
        </div>

        <div class="card">
          <div class="section-title">Vrhunske momčadi tjedna</div>
          <div class="top-weekly">
            <div v-for="p in topTjedna" :key="p.id" class="top-row">
              <div class="tr-info">
                <div class="tr-team">{{ p.naziv_momcadi || p.teamName }}</div>
                <div class="tr-name">{{ p.ime || p.name }}</div>
              </div>
              <div class="tr-pts">+{{ p.tjedni_bodovi ?? p.weeklyPoints ?? 0 }}</div>
            </div>
            <div v-if="!topTjedna.length" class="empty-mini">Nema bodova ovaj tjedan</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useLeagueStore } from '@/stores/league'

const league = useLeagueStore()

const novaLigaNaziv = ref('')
const ligaKod       = ref('')
const actionLoading = ref(false)
const actionError   = ref('')
const copied        = ref(false)
const showAdd       = ref(false)

onMounted(() => league.fetchLiga())

const topTjedna = computed(() =>
  [...league.ligaStandings]
    .sort((a, b) => (b.tjedni_bodovi ?? 0) - (a.tjedni_bodovi ?? 0))
    .slice(0, 5)
)

async function kreirajLigu() {
  actionError.value = ''
  actionLoading.value = true
  try {
    const kod = await league.kreirajLigu(novaLigaNaziv.value.trim())
    novaLigaNaziv.value = ''
    showAdd.value = false
    alert(`Liga kreirana! Kod: ${kod}`)
  } catch (e) {
    actionError.value = e.response?.data?.greska || 'Greška pri kreiranju'
  } finally {
    actionLoading.value = false
  }
}

async function pridruzise() {
  actionError.value = ''
  actionLoading.value = true
  try {
    await league.pridruziseLigi(ligaKod.value.trim().toUpperCase())
    ligaKod.value = ''
    showAdd.value = false
  } catch (e) {
    actionError.value = e.response?.data?.greska || 'Nevažeći kod ili greška'
  } finally {
    actionLoading.value = false
  }
}

function copyKod() {
  const kod = league.selectedLiga?.kod
  if (!kod) return
  navigator.clipboard.writeText(kod).then(() => {
    copied.value = true
    setTimeout(() => { copied.value = false }, 2500)
  })
}

function getRankClass(rank) {
  if (rank === 1) return 'gold'
  if (rank === 2) return 'silver'
  if (rank === 3) return 'bronze'
  return ''
}
</script>

<style scoped>
.league-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.league-bar .selector { display: flex; align-items: center; gap: 8px; color: var(--text-secondary); font-size: 0.9rem; }
.league-bar select {
  padding: 8px 12px;
  border-radius: var(--radius-sm);
  background: var(--bg-card);
  border: 1px solid var(--border-subtle);
  color: var(--text-primary);
  font-size: 0.9rem;
}

.league-layout {
  display: grid;
  grid-template-columns: 1fr 340px;
  gap: 24px;
}

@media (max-width: 1024px) {
  .league-layout { grid-template-columns: 1fr; }
}

.no-league-state { display: flex; justify-content: center; padding: 24px 0 40px; }
.no-league-card  { max-width: 640px; width: 100%; text-align: center; padding: 40px; }
.nl-title { font-family: 'Outfit', sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--text-primary); margin-bottom: 8px; }
.nl-sub   { color: var(--text-secondary); margin-bottom: 32px; }

.nl-actions {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  gap: 20px;
  align-items: center;
  text-align: left;
}

.nl-action-box h3 { font-size: 0.95rem; font-weight: 600; color: var(--text-primary); margin-bottom: 12px; }

.nl-divider {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-muted);
  background: rgba(255,255,255,0.05);
  border: 1px solid var(--border-subtle);
  border-radius: 50%;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.rank-circle {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.05);
  font-weight: 700;
  font-size: 0.85rem;
}

.rank-circle.gold   { background: rgba(245,158,11,0.2); color: var(--accent-gold); border: 1px solid rgba(245,158,11,0.3); }
.rank-circle.silver { background: rgba(148,163,184,0.15); color: #94a3b8; }
.rank-circle.bronze { background: rgba(180,120,60,0.15); color: #cd7f32; }

tr.highlight td { background: rgba(0,208,132,0.05); }

.team-info { display: flex; flex-direction: column; }
.team-name { font-weight: 600; color: var(--text-primary); }
.manager-name { font-size: 0.75rem; color: var(--text-muted); }

.gw-points    { font-size: 0.85rem; color: var(--accent-green); font-weight: 500; }
.total-points { font-family: 'Outfit', sans-serif; font-size: 1.1rem; }

.info-list { display: flex; flex-direction: column; gap: 12px; }
.info-item { display: flex; justify-content: space-between; font-size: 0.9rem; }
.info-label { color: var(--text-secondary); }
.info-value { font-weight: 600; color: var(--text-primary); }
.info-value.code { color: var(--accent-blue); font-family: monospace; letter-spacing: 0.1em; font-size: 1rem; }

.top-weekly { display: flex; flex-direction: column; gap: 12px; }
.top-row { display: flex; justify-content: space-between; align-items: center; padding-bottom: 8px; border-bottom: 1px solid var(--border-subtle); }
.top-row:last-child { border-bottom: none; }
.tr-team { font-size: 0.85rem; font-weight: 600; color: var(--text-primary); }
.tr-name { font-size: 0.75rem; color: var(--text-muted); }
.tr-pts  { color: var(--accent-green); font-weight: 700; font-size: 0.9rem; }

.empty-mini { font-size: 0.85rem; color: var(--text-muted); text-align: center; padding: 16px 0; }
</style>
