<template>
  <div class="public-page">
    <header class="public-nav">
      <div class="brand-name">Fantasy<span>HNL</span></div>
      <div class="nav-actions">
        <RouterLink to="/login" class="btn btn-secondary btn-sm">Prijava</RouterLink>
        <RouterLink to="/register" class="btn btn-primary btn-sm">Registracija</RouterLink>
      </div>
    </header>

    <div class="page">
      <div class="page-header">
        <h1 class="page-title">Igrači - javni pregled</h1>
        <p class="page-subtitle">Pregledaj sve dostupne igrače. Za slaganje momčadi prijavi se ili registriraj.</p>
      </div>

      <div class="card">
        <div class="toolbar">
          <input v-model="filter" class="form-input" placeholder="Pretraži igrača..." style="max-width:260px" />
          <select v-model="pozFilter" class="form-input" style="max-width:180px">
            <option value="">Sve pozicije</option>
            <option>GK</option>
            <option>DEF</option>
            <option>MID</option>
            <option>FWD</option>
          </select>
        </div>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Ime</th>
                <th>Klub</th>
                <th>Poz.</th>
                <th style="text-align:right">Cijena</th>
                <th style="text-align:right">Bodovi</th>
                <th style="text-align:right">Forma</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ig in filtrirani" :key="ig.id">
                <td>{{ ig.ime }}</td>
                <td>{{ ig.klub }}</td>
                <td>{{ ig.pozicija }}</td>
                <td style="text-align:right">{{ ig.cijena }}M</td>
                <td style="text-align:right">{{ ig.ukupni_bodovi }}</td>
                <td style="text-align:right">{{ ig.forma }}</td>
              </tr>
              <tr v-if="!filtrirani.length">
                <td colspan="6" style="text-align:center;color:var(--text-muted)">Nema igrača za prikaz</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/api'

const igraci    = ref([])
const filter    = ref('')
const pozFilter = ref('')

onMounted(async () => {
  try {
    const { data } = await api.get('/api/igraci')
    igraci.value = data
  } catch (e) {
    igraci.value = []
  }
})

const filtrirani = computed(() =>
  igraci.value.filter(ig => {
    const imeMatch = ig.ime.toLowerCase().includes(filter.value.toLowerCase())
    const pozMatch = !pozFilter.value || ig.pozicija === pozFilter.value
    return imeMatch && pozMatch
  })
)
</script>

<style scoped>
.public-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 24px;
  border-bottom: 1px solid var(--border-subtle);
  position: sticky;
  top: 0;
  background: var(--bg-primary);
  z-index: 10;
}
.brand-name { font-family: 'Outfit', sans-serif; font-size: 1.4rem; font-weight: 800; color: var(--text-primary); }
.brand-name span { color: var(--accent-green); }
.nav-actions { display: flex; gap: 10px; }
.toolbar { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
</style>
