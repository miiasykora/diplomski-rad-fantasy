<template>
  <div class="page">
    <div class="page-header" style="display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:16px;">
      <div>
        <h1 class="page-title">
          <svg style="margin-right:12px; vertical-align:middle; color:var(--accent-green)" xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
          Moja Momčad
        </h1>
        <p class="page-subtitle">Formacija {{ team.formation }} · {{ team.teamCount }}/11 igrača · {{ team.availableBudget }}M preostalo</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button class="btn btn-secondary" @click="handleAutoFill">
          <svg style="margin-right:6px" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/></svg>
          Auto-popuni
        </button>
        <select class="form-select" style="width:auto;" v-model="selectedFormation" @change="changeFormation">
          <option v-for="f in team.formations" :key="f" :value="f">{{ f }}</option>
        </select>
        <RouterLink to="/triste" class="btn btn-primary">+ Dodaj igrača</RouterLink>
      </div>
    </div>


    <div class="card" style="margin-bottom:20px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <span class="stat-label">Iskorišten budžet</span>
        <span style="font-weight:700;color:var(--accent-green);">{{ team.teamValue.toFixed(1) }}M / 100M</span>
      </div>
      <div class="progress-bar">
        <div class="progress-fill" :style="{ width: (team.teamValue / 100 * 100) + '%' }"></div>
      </div>
    </div>


    <div class="alert alert-info" style="margin-bottom:20px;" v-if="team.teamCount > 0">
      <svg style="margin-right:8px" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>
      Kapetan: <strong>{{ captainName }}</strong> (2× bodovi) &nbsp;|&nbsp;
      <svg style="margin-right:8px; margin-left:8px" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
      Zamjenski kapetan: <strong>{{ viceName }}</strong>
    </div>


    <div class="pitch-container">
      <div class="pitch pitch-bg">

        <div class="pitch-center-circle"></div>
        <div class="pitch-center-line"></div>
        <div class="pitch-penalty-top"></div>
        <div class="pitch-penalty-bottom"></div>


        <div class="pitch-row goalkeepers">
          <PlayerCard
            v-for="p in team.byPosition('GK')"
            :key="p.id"
            :player="p"
            :isCaptain="team.captain === p.id"
            :isVice="team.viceCaptain === p.id"
            @remove="team.removePlayer(p.id)"
            @setCaptain="team.setCaptain(p.id)"
            @setVice="team.setViceCaptain(p.id)"
          />
          <EmptySlot v-for="n in (config.GK - team.byPosition('GK').length)" :key="'gk-empty-'+n" pos="GK" />
        </div>

        <div class="pitch-row defenders">
          <PlayerCard
            v-for="p in team.byPosition('DEF')"
            :key="p.id"
            :player="p"
            :isCaptain="team.captain === p.id"
            :isVice="team.viceCaptain === p.id"
            @remove="team.removePlayer(p.id)"
            @setCaptain="team.setCaptain(p.id)"
            @setVice="team.setViceCaptain(p.id)"
          />
          <EmptySlot v-for="n in (config.DEF - team.byPosition('DEF').length)" :key="'def-empty-'+n" pos="DEF" />
        </div>

        <div class="pitch-row midfielders">
          <PlayerCard
            v-for="p in team.byPosition('MID')"
            :key="p.id"
            :player="p"
            :isCaptain="team.captain === p.id"
            :isVice="team.viceCaptain === p.id"
            @remove="team.removePlayer(p.id)"
            @setCaptain="team.setCaptain(p.id)"
            @setVice="team.setViceCaptain(p.id)"
          />
          <EmptySlot v-for="n in (config.MID - team.byPosition('MID').length)" :key="'mid-empty-'+n" pos="MID" />
        </div>

        <div class="pitch-row forwards">
          <PlayerCard
            v-for="p in team.byPosition('FWD')"
            :key="p.id"
            :player="p"
            :isCaptain="team.captain === p.id"
            :isVice="team.viceCaptain === p.id"
            @remove="team.removePlayer(p.id)"
            @setCaptain="team.setCaptain(p.id)"
            @setVice="team.setViceCaptain(p.id)"
          />
          <EmptySlot v-for="n in (config.FWD - team.byPosition('FWD').length)" :key="'fwd-empty-'+n" pos="FWD" />
        </div>
      </div>
    </div>


    <div class="card" style="margin-top:24px;" v-if="team.teamCount > 0">
      <div class="section-title">Popis momčadi</div>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Igrač</th>
              <th>Klub</th>
              <th>Poz.</th>
              <th>Bodovi</th>
              <th>Cijena</th>
              <th>Kapetan</th>
              <th>Akcija</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in team.myTeam" :key="p.id">
              <td><strong>{{ p.ime || p.name }}</strong></td>
              <td><span class="badge badge-muted">{{ p.klub || p.club }}</span></td>
              <td>
                <span class="badge" :class="posBadge(p.pozicija || p.position)">{{ p.pozicija || p.position }}</span>
              </td>
              <td><strong style="color:var(--accent-green)">{{ p.ukupni_bodovi ?? p.points }}</strong></td>
              <td>{{ p.cijena ?? p.price }}M</td>
              <td>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn-sm" :class="team.captain === p.id ? 'btn-primary' : 'btn-secondary'" @click="team.setCaptain(p.id)">C</button>
                  <button class="btn btn-sm" :class="team.viceCaptain === p.id ? 'btn-secondary' : 'btn-ghost'" @click="team.setViceCaptain(p.id)">V</button>
                </div>
              </td>
              <td>
                <button class="btn btn-danger btn-sm" @click="team.removePlayer(p.id)">Ukloni</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>


    <div class="empty-state" v-else>
      <div class="icon">--</div>
      <h3>Momčad je prazna</h3>
      <p>Odaberi igrače na tržištu i složi svoju momčad</p>
      <RouterLink to="/triste" class="btn btn-primary" style="margin-top:16px;">Tržište igrača</RouterLink>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useTeamStore } from '@/stores/team'
import PlayerCard from '@/components/PlayerCard.vue'
import EmptySlot from '@/components/EmptySlot.vue'

const team = useTeamStore()
const selectedFormation = ref(team.formation)

onMounted(() => team.fetchMomcad())

const config = computed(() => team.formationConfig)

const captainName = computed(() =>
  team.myTeam.find(p => p.id === team.captain)?.ime ||
  team.myTeam.find(p => p.id === team.captain)?.name || 'Nije odabran'
)
const viceName = computed(() =>
  team.myTeam.find(p => p.id === team.viceCaptain)?.ime ||
  team.myTeam.find(p => p.id === team.viceCaptain)?.name || 'Nije odabran'
)

async function changeFormation() {
  if (confirm(`Promjenom formacije u ${selectedFormation.value} momčad će biti resetirana. Nastavi?`)) {
    await team.setFormation(selectedFormation.value)
  } else {
    selectedFormation.value = team.formation
  }
}

async function handleAutoFill() {
  if (team.teamCount > 0 && !confirm('Ova akcija će poništiti tvoju trenutnu momčad. Želiš li nastaviti?')) {
    return
  }
  await team.autoFillTeam()
}

function posBadge(pos) {
  return { GK: 'pos-gk-bg', DEF: 'pos-def-bg', MID: 'pos-mid-bg', FWD: 'pos-fwd-bg' }[pos] || 'badge-muted'
}
</script>

<style scoped>
.pitch-container {
  overflow-x: auto;
  border-radius: var(--radius-xl);
  box-shadow: 0 8px 40px rgba(0,0,0,0.5);
}

.pitch {
  min-width: 600px;
  min-height: 560px;
  border-radius: var(--radius-xl);
  border: 3px solid rgba(255,255,255,0.1);
  display: flex;
  flex-direction: column;
  justify-content: space-around;
  align-items: center;
  padding: 30px 20px;
  position: relative;
  overflow: hidden;
}

.pitch-center-circle {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 130px;
  height: 130px;
  border: 2px solid rgba(255,255,255,0.12);
  border-radius: 50%;
  pointer-events: none;
}

.pitch-center-line {
  position: absolute;
  top: 50%;
  left: 10%;
  right: 10%;
  height: 2px;
  background: rgba(255,255,255,0.1);
  transform: translateY(-50%);
  pointer-events: none;
}

.pitch-penalty-top {
  position: absolute;
  top: 8px;
  left: 50%;
  transform: translateX(-50%);
  width: 200px;
  height: 80px;
  border: 2px solid rgba(255,255,255,0.1);
  border-top: none;
  pointer-events: none;
}

.pitch-penalty-bottom {
  position: absolute;
  bottom: 8px;
  left: 50%;
  transform: translateX(-50%);
  width: 200px;
  height: 80px;
  border: 2px solid rgba(255,255,255,0.1);
  border-bottom: none;
  pointer-events: none;
}

.pitch-row {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 16px;
  width: 100%;
  position: relative;
  z-index: 1;
}
</style>
