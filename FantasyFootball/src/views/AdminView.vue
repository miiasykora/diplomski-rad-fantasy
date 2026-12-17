<template>
  <div class="admin-wrap">
    <h1>Admin Panel</h1>

    <div class="tabs">
      <button v-for="t in tabs" :key="t.key"
        :class="['tab', { active: activeTab === t.key }]"
        @click="activeTab = t.key">
        {{ t.label }}
      </button>
    </div>

    <section v-if="activeTab === 'kola'">
      <div class="card">
        <h2>Novo kolo</h2>
        <div class="form-row">
          <input v-model="novoKolo.naziv" placeholder="Naziv (npr. Kolo 2)" />
          <input v-model="novoKolo.datum_od" type="date" />
          <input v-model="novoKolo.datum_do" type="date" />
          <button class="btn-primary" @click="kreirajKolo">Kreiraj</button>
        </div>
      </div>
      <div class="card">
        <h2>Sva kola</h2>
        <table>
          <thead><tr><th>ID</th><th>Naziv</th><th>Od</th><th>Do</th><th>Aktivno</th><th>Akcija</th></tr></thead>
          <tbody>
            <tr v-for="k in kola" :key="k.id">
              <td>{{ k.id }}</td>
              <td>{{ k.naziv }}</td>
              <td>{{ k.datum_od || '-' }}</td>
              <td>{{ k.datum_do || '-' }}</td>
              <td>{{ k.aktivno ? 'Da' : '' }}</td>
              <td>
                <button v-if="!k.aktivno" class="btn-sm btn-green" @click="aktivirajKolo(k.id)">Aktiviraj</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section v-if="activeTab === 'utakmice'">
      <div class="card">
        <h2>Nova utakmica</h2>
        <div class="form-row">
          <select v-model="novaUtakmica.kolo_id">
            <option value="">Odaberi kolo</option>
            <option v-for="k in kola" :key="k.id" :value="k.id">{{ k.naziv }}</option>
          </select>
          <select v-model="novaUtakmica.domacin_id">
            <option value="">Domaćin</option>
            <option v-for="k in klubovi" :key="k.id" :value="k.id">{{ k.naziv }}</option>
          </select>
          <select v-model="novaUtakmica.gost_id">
            <option value="">Gost</option>
            <option v-for="k in klubovi" :key="k.id" :value="k.id">{{ k.naziv }}</option>
          </select>
          <input v-model="novaUtakmica.datum" type="datetime-local" />
          <button class="btn-primary" @click="kreirajUtakmicu">Kreiraj</button>
        </div>
      </div>

      <div class="card">
        <h2>Filtriraj po kolu</h2>
        <div class="form-row">
          <select v-model="filtriranoKolo" @change="ucitajUtakmice">
            <option value="">Sve utakmice</option>
            <option v-for="k in kola" :key="k.id" :value="k.id">{{ k.naziv }}</option>
          </select>
        </div>
        <table>
          <thead><tr><th>Kolo</th><th>Domaćin</th><th>Gost</th><th>Rezultat</th><th>Status</th><th>Akcija</th></tr></thead>
          <tbody>
            <tr v-for="u in utakmice" :key="u.id">
              <td>{{ u.kolo_naziv }}</td>
              <td>{{ u.domacin }}</td>
              <td>{{ u.gost }}</td>
              <td>
                <span v-if="u.status === 'odigrana'">{{ u.golovi_domacin }} : {{ u.golovi_gost }}</span>
                <div v-else class="inline-form">
                  <input v-model.number="u._gd" type="number" min="0" style="width:50px" placeholder="GD"/>
                  <span>:</span>
                  <input v-model.number="u._gg" type="number" min="0" style="width:50px" placeholder="GG"/>
                  <button class="btn-sm btn-blue" @click="unesRezultat(u)">Unesi</button>
                </div>
              </td>
              <td>{{ u.status }}</td>
              <td>
                <button class="btn-sm btn-orange" @click="otvorNastupe(u)">Nastupi</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section v-if="activeTab === 'nastupi'">
      <div v-if="!aktivnaUtakmica" class="card info">
        Odaberi utakmicu → klikni "Nastupi" u tabu Utakmice
      </div>
      <div v-else class="card">
        <h2>{{ aktivnaUtakmica.domacin }} vs {{ aktivnaUtakmica.gost }}</h2>
        <p class="hint">Unesi statistike za svakog igrača. Sprema se odmah po kliku.</p>
        <table class="nastup-table">
          <thead>
            <tr>
              <th>Igrač</th><th>Klub</th><th>Poz.</th>
              <th>Min</th><th>Gol</th><th>Ast</th><th>CS</th><th>ŽK</th><th>CK</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ig in nastupiIgraci" :key="ig.id">
              <td>{{ ig.ime }}</td>
              <td>{{ ig.klub }}</td>
              <td><span :class="'poz poz-' + ig.pozicija">{{ ig.pozicija }}</span></td>
              <td><input v-model.number="ig._min" type="number" min="0" max="120" class="stat-input" /></td>
              <td><input v-model.number="ig._gol" type="number" min="0" class="stat-input" /></td>
              <td><input v-model.number="ig._ast" type="number" min="0" class="stat-input" /></td>
              <td><input v-model.number="ig._cs"  type="number" min="0" max="1" class="stat-input" /></td>
              <td><input v-model.number="ig._zk"  type="number" min="0" max="1" class="stat-input" /></td>
              <td><input v-model.number="ig._ck"  type="number" min="0" max="1" class="stat-input" /></td>
              <td><button class="btn-sm btn-green" @click="spremiNastup(ig)">Spremi</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section v-if="activeTab === 'igraci'">
      <div class="card">
        <h2>Izvor podataka: CSV datoteka</h2>
        <p class="hint">Zamjenjuje trenutni skup igrača podacima iz CSV datoteke. Odaberi datoteku sa svog računala ili učitaj zadanu.</p>
        <div class="form-row">
          <input type="file" accept=".csv,text/csv" @change="csvDatotekaOdabrana" />
        </div>
        <p v-if="csvDatoteka" class="hint">Odabrano: <strong>{{ csvDatoteka.name }}</strong></p>
        <button class="btn-primary" :disabled="csvUTijeku" @click="uvozCsv">
          {{ csvUTijeku ? 'Uvoz u tijeku...' : (csvDatoteka ? 'Učitaj odabranu datoteku (zamijeni)' : 'Učitaj zadanu datoteku (zamijeni)') }}
        </button>
        <div v-if="csvRezultat" class="success-box">{{ csvRezultat }}</div>
      </div>
      <div class="card">
        <h2>Dodaj igrača</h2>
        <div class="form-row">
          <input v-model="noviIgrac.ime" placeholder="Ime i prezime" />
          <select v-model="noviIgrac.pozicija">
            <option value="">Pozicija</option>
            <option>GK</option><option>DEF</option><option>MID</option><option>FWD</option>
          </select>
          <select v-model="noviIgrac.klub_id">
            <option value="">Klub</option>
            <option v-for="k in klubovi" :key="k.id" :value="k.id">{{ k.naziv }}</option>
          </select>
          <input v-model.number="noviIgrac.cijena" type="number" step="0.5" min="4" placeholder="Cijena (M)" />
          <button class="btn-primary" @click="dodajIgraca">Dodaj</button>
        </div>
      </div>

      <div class="card">
        <div class="toolbar">
          <input v-model="igracFilter" placeholder="Pretraži igrača..." class="search-input" />
          <select v-model="igracPozFilter">
            <option value="">Sve pozicije</option>
            <option>GK</option><option>DEF</option><option>MID</option><option>FWD</option>
          </select>
        </div>
        <table>
          <thead><tr><th>Ime</th><th>Poz.</th><th>Klub</th><th>Cijena</th><th>Bod.</th><th>Forma</th><th>Dostupan</th><th>Akcija</th></tr></thead>
          <tbody>
            <tr v-for="ig in filtriranIgraci" :key="ig.id" :class="{ nedostupan: !ig.dostupan }">
              <td>{{ ig.ime }}</td>
              <td><span :class="'poz poz-' + ig.pozicija">{{ ig.pozicija }}</span></td>
              <td>{{ ig.klub }}</td>
              <td>{{ ig.cijena }}M</td>
              <td>{{ ig.ukupni_bodovi }}</td>
              <td>{{ ig.forma }}</td>
              <td>{{ ig.dostupan ? 'Da' : 'Ne' }}</td>
              <td>
                <button class="btn-sm btn-orange" @click="toggleEdit(ig)">Uredi</button>
                <button v-if="ig.dostupan" class="btn-sm btn-red" @click="deaktivirajIgraca(ig.id)">Deaktiviraj</button>
                <button v-else class="btn-sm btn-green" @click="aktivirajIgraca(ig.id)">Aktiviraj</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="editIgrac" class="modal-overlay" @click.self="editIgrac = null">
        <div class="modal">
          <h3>Uredi: {{ editIgrac.ime }}</h3>
          <div class="form-col">
            <label>Ime: <input v-model="editIgrac.ime" /></label>
            <label>Pozicija:
              <select v-model="editIgrac.pozicija">
                <option>GK</option><option>DEF</option><option>MID</option><option>FWD</option>
              </select>
            </label>
            <label>Klub:
              <select v-model="editIgrac.klub_id">
                <option v-for="k in klubovi" :key="k.id" :value="k.id">{{ k.naziv }}</option>
              </select>
            </label>
            <label>Cijena: <input v-model.number="editIgrac.cijena" type="number" step="0.5" /></label>
            <label>Golovi: <input v-model.number="editIgrac.golovi" type="number" /></label>
            <label>Asistencije: <input v-model.number="editIgrac.asistencije" type="number" /></label>
            <label>Ukupni bodovi: <input v-model.number="editIgrac.ukupni_bodovi" type="number" /></label>
          </div>
          <div class="modal-actions">
            <button class="btn-primary" @click="spremiEditIgraca">Spremi</button>
            <button class="btn-ghost" @click="editIgrac = null">Odustani</button>
          </div>
        </div>
      </div>
    </section>

    <section v-if="activeTab === 'korisnici'">
      <div class="card">
        <h2>Registrirani korisnici</h2>
        <table>
          <thead><tr><th>ID</th><th>Ime</th><th>Email</th><th>Uloga</th><th>Ukupni bod.</th><th>Tjed. bod.</th><th>Kreiran</th></tr></thead>
          <tbody>
            <tr v-for="k in korisnici" :key="k.id">
              <td>{{ k.id }}</td>
              <td>{{ k.ime }}</td>
              <td>{{ k.email }}</td>
              <td><span :class="k.uloga === 'admin' ? 'badge-admin' : 'badge-user'">{{ k.uloga }}</span></td>
              <td>{{ k.ukupni_bodovi }}</td>
              <td>{{ k.tjedni_bodovi }}</td>
              <td>{{ new Date(k.kreiran).toLocaleDateString('hr') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section v-if="activeTab === 'bodovanje'">
      <div class="card bodovanje-card">
        <h2>Pokretanje bodovanja</h2>
        <p>Bodovanje se pokreće za <strong>aktivno kolo</strong>. Sustav će izračunati bodove svih igrača na temelju unesenih nastupa, dodijeliti bodove korisnicima (kapetan ×2, transferi -4), ažurirati ljestvice i deaktivirati kolo.</p>
        <div v-if="aktivnoKolo" class="aktivno-kolo">
          Aktivno kolo: <strong>{{ aktivnoKolo.naziv }}</strong>
        </div>
        <div v-else class="warn">Nema aktivnog kola. Aktiviraj kolo u tabu "Kola".</div>
        <button class="btn-danger" :disabled="!aktivnoKolo || bodovanjeUTijeku" @click="pokreniBodovanje">
          {{ bodovanjeUTijeku ? 'Bodovanje u tijeku...' : 'Pokreni bodovanje' }}
        </button>
        <div v-if="bodovanjeRezultat" class="success-box">{{ bodovanjeRezultat }}</div>
      </div>
    </section>

    <div v-if="poruka" :class="['toast', porukaType]">{{ poruka }}</div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import api from '@/api.js'

const activeTab = ref('kola')
const tabs = [
  { key: 'kola',      label: 'Kola' },
  { key: 'utakmice',  label: 'Utakmice' },
  { key: 'nastupi',   label: 'Nastupi' },
  { key: 'igraci',    label: 'Igrači' },
  { key: 'korisnici', label: 'Korisnici' },
  { key: 'bodovanje', label: 'Bodovanje' },
]

const kola          = ref([])
const klubovi       = ref([])
const utakmice      = ref([])
const korisnici     = ref([])
const igraci        = ref([])
const nastupiIgraci = ref([])
const aktivnaUtakmica = ref(null)

const novoKolo      = ref({ naziv: '', datum_od: '', datum_do: '' })
const novaUtakmica  = ref({ kolo_id: '', domacin_id: '', gost_id: '', datum: '' })
const noviIgrac     = ref({ ime: '', pozicija: '', klub_id: '', cijena: 5.0 })
const editIgrac     = ref(null)
const filtriranoKolo = ref('')
const igracFilter   = ref('')
const igracPozFilter = ref('')

const bodovanjeUTijeku  = ref(false)
const bodovanjeRezultat = ref('')
const csvUTijeku   = ref(false)
const csvRezultat  = ref('')
const csvDatoteka  = ref(null)
const poruka    = ref('')
const porukaType = ref('info')

const aktivnoKolo = computed(() => kola.value.find(k => k.aktivno == 1))

const filtriranIgraci = computed(() => {
  return igraci.value.filter(ig => {
    const imeMatch = ig.ime.toLowerCase().includes(igracFilter.value.toLowerCase())
    const pozMatch = !igracPozFilter.value || ig.pozicija === igracPozFilter.value
    return imeMatch && pozMatch
  })
})

onMounted(async () => {
  await Promise.all([ucitajKola(), ucitajKlubove()])
})

watch(activeTab, async (tab) => {
  if (tab === 'utakmice') await ucitajUtakmice()
  if (tab === 'igraci')   await ucitajIgrace()
  if (tab === 'korisnici') await ucitajKorisnike()
})

async function ucitajKola() {
  const res = await api.get('/api/admin/kola')
  kola.value = res.data
}

async function ucitajKlubove() {
  const res = await api.get('/api/admin/klubovi')
  klubovi.value = res.data
}

async function ucitajUtakmice() {
  const url = filtriranoKolo.value
    ? `/api/admin/utakmice/kolo/${filtriranoKolo.value}`
    : '/api/admin/utakmice'
  const res = await api.get(url)
  utakmice.value = res.data.map(u => ({ ...u, _gd: 0, _gg: 0 }))
}

async function ucitajIgrace() {
  const res = await api.get('/api/admin/igraci')
  igraci.value = res.data
}

async function ucitajKorisnike() {
  const res = await api.get('/api/admin/korisnici')
  korisnici.value = res.data
}

async function kreirajKolo() {
  if (!novoKolo.value.naziv) return prikaziPoruku('Upiši naziv kola', 'error')
  await api.post('/api/admin/kola', novoKolo.value)
  novoKolo.value = { naziv: '', datum_od: '', datum_do: '' }
  await ucitajKola()
  prikaziPoruku('Kolo kreirano ✓')
}

async function aktivirajKolo(id) {
  await api.put(`/api/admin/kola/${id}/aktiviraj`)
  await ucitajKola()
  prikaziPoruku('Kolo aktivirano ✓')
}

async function kreirajUtakmicu() {
  const u = novaUtakmica.value
  if (!u.kolo_id || !u.domacin_id || !u.gost_id)
    return prikaziPoruku('Odaberi kolo, domaćina i gosta', 'error')
  await api.post('/api/admin/utakmice', u)
  novaUtakmica.value = { kolo_id: '', domacin_id: '', gost_id: '', datum: '' }
  await ucitajUtakmice()
  prikaziPoruku('Utakmica kreirana ✓')
}

async function unesRezultat(u) {
  await api.post(`/api/admin/utakmice/${u.id}/rezultat`, {
    golovi_domacin: u._gd ?? 0,
    golovi_gost:    u._gg ?? 0
  })
  await ucitajUtakmice()
  prikaziPoruku('Rezultat unesen ✓')
}

async function otvorNastupe(utakmica) {
  aktivnaUtakmica.value = utakmica
  activeTab.value = 'nastupi'
  const res = await api.get(`/api/admin/nastupi/${utakmica.id}`)
  nastupiIgraci.value = res.data.igraci.map(ig => ({
    ...ig,
    _min: ig.odigrao_minute ?? 0,
    _gol: ig.golovi ?? 0,
    _ast: ig.asistencije ?? 0,
    _cs:  ig.cista_mreza ?? 0,
    _zk:  ig.zuti_karton ?? 0,
    _ck:  ig.crveni_karton ?? 0,
  }))
}

async function spremiNastup(ig) {
  await api.post('/api/admin/nastupi', {
    igrac_id:       ig.id,
    utakmica_id:    aktivnaUtakmica.value.id,
    odigrao_minute: ig._min,
    golovi:         ig._gol,
    asistencije:    ig._ast,
    cista_mreza:    ig._cs,
    zuti_karton:    ig._zk,
    crveni_karton:  ig._ck,
  })
  prikaziPoruku(`${ig.ime} - nastup spremljen ✓`)
}

async function dodajIgraca() {
  const ig = noviIgrac.value
  if (!ig.ime || !ig.pozicija || !ig.klub_id)
    return prikaziPoruku('Sva polja su obavezna', 'error')
  await api.post('/api/admin/igraci', ig)
  noviIgrac.value = { ime: '', pozicija: '', klub_id: '', cijena: 5.0 }
  await ucitajIgrace()
  prikaziPoruku('Igrač dodan ✓')
}

function toggleEdit(ig) {
  editIgrac.value = { ...ig }
}

async function spremiEditIgraca() {
  await api.put(`/api/admin/igraci/${editIgrac.value.id}`, editIgrac.value)
  editIgrac.value = null
  await ucitajIgrace()
  prikaziPoruku('Igrač ažuriran ✓')
}

async function deaktivirajIgraca(id) {
  await api.delete(`/api/admin/igraci/${id}`)
  await ucitajIgrace()
  prikaziPoruku('Igrač deaktiviran')
}

async function aktivirajIgraca(id) {
  await api.put(`/api/admin/igraci/${id}`, { dostupan: 1 })
  await ucitajIgrace()
  prikaziPoruku('Igrač aktiviran ✓')
}

async function pokreniBodovanje() {
  if (!confirm('Pokrećeš bodovanje za aktivno kolo. Jesi li siguran?')) return
  bodovanjeUTijeku.value = true
  bodovanjeRezultat.value = ''
  try {
    const res = await api.post('/api/admin/bodovanje')
    bodovanjeRezultat.value = `${res.data.poruka} - bodovano ${res.data.igraci_bodovani} igrača`
    await ucitajKola()
  } catch (e) {
    bodovanjeRezultat.value = (e.response?.data?.greska || 'Greška pri bodovanju')
  } finally {
    bodovanjeUTijeku.value = false
  }
}

function csvDatotekaOdabrana(e) {
  csvDatoteka.value = e.target.files && e.target.files[0] ? e.target.files[0] : null
}

async function uvozCsv() {
  const izvor = csvDatoteka.value ? `datoteke "${csvDatoteka.value.name}"` : 'zadane datoteke'
  if (!confirm(`Ovo ZAMJENJUJE trenutni skup igrača i klubova podacima iz ${izvor}. Postojeće momčadi korisnika bit će ispražnjene. Nastavi?`)) return
  csvUTijeku.value = true
  csvRezultat.value = ''
  try {
    let res
    if (csvDatoteka.value) {
      const fd = new FormData()
      fd.append('csv', csvDatoteka.value)
      res = await api.post('/api/admin/uvoz-csv', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    } else {
      res = await api.post('/api/admin/uvoz-csv')
    }
    const iz = res.data.izvjestaj
    csvRezultat.value = `Učitano ${iz.igraca} igrača iz ${iz.klubova} klubova (izvor: CSV).`
    await ucitajIgrace()
    await ucitajKlubove()
  } catch (e) {
    csvRezultat.value = 'Greška: ' + (e.response?.data?.greska || 'uvoz nije uspio')
  } finally {
    csvUTijeku.value = false
  }
}

function prikaziPoruku(tekst, tip = 'success') {
  poruka.value = tekst
  porukaType.value = tip
  setTimeout(() => { poruka.value = '' }, 3000)
}
</script>

<style scoped>
.admin-wrap { max-width: 1100px; margin: 0 auto; padding: 24px; color: #1e293b; }
h1 { font-size: 1.6rem; margin-bottom: 16px; color: #eab308; }
h2 { font-size: 1.1rem; margin-bottom: 12px; color: #1a3c5e; }

.tabs { display: flex; gap: 6px; margin-bottom: 20px; flex-wrap: wrap; }
.tab { padding: 8px 16px; border: 1px solid #ccc; background: #f5f7fa; border-radius: 6px; cursor: pointer; font-size: 0.9rem; }
.tab.active { background: #1a3c5e; color: #fff; border-color: #1a3c5e; }

.card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; margin-bottom: 16px; }
.info { color: #555; font-style: italic; }

.form-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.form-col  { display: flex; flex-direction: column; gap: 10px; }
.form-col label { display: flex; flex-direction: column; gap: 4px; font-size: 0.9rem; }

input, select { padding: 7px 10px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 0.9rem; }
.search-input { min-width: 220px; }
.toolbar { display: flex; gap: 10px; margin-bottom: 12px; }

table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
th { background: #f0f4f8; color: #334155; padding: 8px 10px; text-align: left; border-bottom: 2px solid #e2e8f0; }
td { padding: 7px 10px; border-bottom: 1px solid #f0f4f8; color: #1e293b; }
tr.nedostupan td { color: #aaa; }

.nastup-table .stat-input { width: 48px; padding: 4px 6px; text-align: center; }

.inline-form { display: flex; align-items: center; gap: 4px; }

.poz { display: inline-block; font-size: 0.82rem; font-weight: 600; color: #334155; }
.poz-GK, .poz-DEF, .poz-MID, .poz-FWD { background: none; }

.badge-admin { background: #7c3aed; color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.78rem; }
.badge-user  { background: #e2e8f0; color: #374151; padding: 2px 8px; border-radius: 4px; font-size: 0.78rem; }

.btn-primary { padding: 8px 16px; background: #1a3c5e; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; box-shadow: none; }
.btn-primary:hover:not(:disabled) { background: #16324e; box-shadow: none; }
.btn-danger  { padding: 10px 24px; background: #dc2626; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 1rem; font-weight: 600; margin-top: 16px; }
.btn-danger:disabled { background: #fca5a5; cursor: not-allowed; }
.btn-ghost   { padding: 8px 16px; background: transparent; border: 1px solid #ccc; border-radius: 6px; cursor: pointer; }
.btn-sm      { padding: 4px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.82rem; margin-right: 4px; }
.btn-green   { background: #d1fae5; color: #065f46; }
.btn-blue    { background: #dbeafe; color: #1e40af; }
.btn-orange  { background: #ffedd5; color: #9a3412; }
.btn-red     { background: #fee2e2; color: #991b1b; }

.bodovanje-card p { color: #4a5568; line-height: 1.6; margin-bottom: 12px; }
.aktivno-kolo { background: #d1fae5; padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; color: #065f46; }
.warn { background: #fef3c7; padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; color: #92400e; }
.success-box { margin-top: 14px; background: #d1fae5; padding: 12px; border-radius: 8px; color: #065f46; font-weight: 600; }
.hint { font-size: 0.85rem; color: #888; margin-bottom: 10px; }

.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.4); display: flex; align-items: center; justify-content: center; z-index: 100; }
.modal { background: #fff; padding: 28px; border-radius: 12px; width: 380px; max-width: 95vw; }
.modal h3 { margin-bottom: 14px; }
.modal-actions { display: flex; gap: 10px; margin-top: 16px; }

.toast { position: fixed; bottom: 24px; right: 24px; padding: 12px 20px; border-radius: 8px; font-weight: 600; z-index: 200; animation: slideIn .3s ease; }
.toast.success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
.toast.error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.toast.info    { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
@keyframes slideIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>
