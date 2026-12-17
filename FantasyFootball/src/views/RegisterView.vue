<template>
  <div class="auth-page">
    <div class="auth-bg">
      <div class="glow glow-1"></div>
      <div class="glow glow-2"></div>
    </div>

    <div class="auth-container">
      <div class="auth-left">
        <div class="brand">
          <div class="logo-icon-wrapper">
             <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10 10 10 0 0 1-10 10 10 10 0 0 1-10-10A10 10 0 0 1 12 2Z"/><path d="M12 12 7.5 7.5"/><path d="m12 12 4.5 4.5"/><path d="m12 12-4.5 4.5"/><path d="m12 12 4.5-4.5"/><path d="M12 2v20"/><path d="M2 12h20"/></svg>
          </div>
          <h1 class="brand-name">Fantasy<span>HNL</span></h1>
        </div>
        <p class="brand-tagline">Počni svoju avanturu besplatno.</p>
        <div class="rules">
          <h3>Pravila igre</h3>
          <ul>
            <li><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M10 7H8a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"/></svg> Odaberi 11 igrača - 1 GK, 4 DEF, 3/4/5 MID, 1-3 FWD (prema formaciji)</li>
            <li><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg> Budžet: 100 milijuna €</li>
            <li><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 0-10 10c0 1.39.27 2.75.79 4.01L15 7l-3-5z"/><path d="M12 2a10 10 0 0 1 10 10c0 1.39-.27 2.75-.79 4.01L9 17l3 5z"/><path d="M12 12a6 6 0 0 0 6-6 6 6 0 0 0-6-6v12z"/><path d="M12 12a6 6 0 0 1-6 6 6 6 0 0 1-6-6h12z"/></svg> Maksimalno 3 igrača iz istog kluba</li>
            <li><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg> Kapetan donosi dvostruke bodove</li>
            <li><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg> Prijenosi: 1 besplatni po kolu (svaki dodatni -4 boda)</li>
          </ul>
        </div>
      </div>

      <div class="auth-right">
        <div class="auth-card">
          <h2 class="auth-title">Kreiraj račun</h2>
          <p class="auth-sub">Pridruži se FantasyHNL ligi</p>

          <form @submit.prevent="handleRegister" class="auth-form">
            <div class="form-group">
              <label class="form-label">Ime i prezime</label>
              <input
                id="register-name"
                v-model="name"
                type="text"
                class="form-input"
                placeholder="Marko Horvat"
                required
              />
            </div>

            <div class="form-group">
              <label class="form-label">Email adresa</label>
              <input
                id="register-email"
                v-model="email"
                type="email"
                class="form-input"
                placeholder="vas@email.com"
                required
              />
            </div>

            <div class="form-group">
              <label class="form-label">Lozinka</label>
              <input
                id="register-password"
                v-model="password"
                type="password"
                class="form-input"
                placeholder="Min. 6 znakova"
                required
                minlength="6"
              />
            </div>

            <div class="form-group">
              <label class="form-label">Naziv momčadi</label>
              <input
                id="register-teamname"
                v-model="teamName"
                type="text"
                class="form-input"
                placeholder="npr. Dalmatinski Zmajevi"
                required
              />
            </div>

            <div class="alert alert-error" v-if="error"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> {{ error }}</div>

            <button id="register-submit" type="submit" class="btn btn-primary btn-full btn-lg" :disabled="loading">
              <span v-if="loading" class="spinner" style="width:20px;height:20px;border-width:2px"></span>
              <span v-else>Registracija →</span>
            </button>
          </form>

          <div class="auth-switch">
            Već imaš račun?
            <RouterLink to="/login">Prijava</RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()

const name = ref('')
const email = ref('')
const password = ref('')
const teamName = ref('')
const error = ref('')
const loading = ref(false)

async function handleRegister() {
  error.value = ''
  if (password.value.length < 6) {
    error.value = 'Lozinka mora imati najmanje 6 znakova'
    return
  }
  loading.value = true
  try {
    await auth.register(name.value, email.value, password.value, teamName.value)
    router.push('/dashboard')
  } catch (e) {
    error.value = e.response?.data?.greska || e.message
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.auth-page {
  min-height: 100vh;
  display: flex;
  align-items: stretch;
  position: relative;
  overflow: hidden;
}

.auth-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(100px);
  opacity: 0.15;
}

.glow-1 {
  width: 500px;
  height: 500px;
  background: var(--accent-blue);
  top: -150px;
  right: 100px;
}

.glow-2 {
  width: 400px;
  height: 400px;
  background: var(--accent-green);
  bottom: -100px;
  left: 200px;
}

.auth-container {
  display: flex;
  width: 100%;
  position: relative;
  z-index: 1;
}

.auth-left {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 60px;
  background: linear-gradient(135deg, rgba(59,130,246,0.05) 0%, transparent 60%);
}

.brand {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 16px;
}

.logo-icon-wrapper {
  width: 54px;
  height: 54px;
  background: rgba(0, 208, 132, 0.1);
  border: 1px solid rgba(0, 208, 132, 0.3);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--accent-green);
  box-shadow: 0 0 20px rgba(0, 208, 132, 0.2);
}

.brand-name {
  font-family: 'Outfit', sans-serif;
  font-size: 2.2rem;
  font-weight: 800;
  color: var(--text-primary);
}

.brand-name span { color: var(--accent-green); }

.brand-tagline {
  font-size: 1.1rem;
  color: var(--text-secondary);
  margin-bottom: 40px;
}

.rules h3 {
  font-family: 'Outfit', sans-serif;
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 16px;
}

.rules ul {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.rules li {
  font-size: 0.9rem;
  color: var(--text-secondary);
  line-height: 1.5;
}

.auth-right {
  width: 480px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px;
  background: rgba(15, 22, 40, 0.8);
  border-left: 1px solid var(--border-subtle);
}

.auth-card {
  width: 100%;
  max-width: 380px;
}

.auth-title {
  font-family: 'Outfit', sans-serif;
  font-size: 1.75rem;
  font-weight: 800;
  color: var(--text-primary);
  margin-bottom: 8px;
}

.auth-sub {
  color: var(--text-secondary);
  margin-bottom: 28px;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 18px;
  margin-bottom: 24px;
}

.auth-switch {
  text-align: center;
  font-size: 0.875rem;
  color: var(--text-secondary);
}

.auth-switch a {
  color: var(--accent-green);
  font-weight: 600;
  text-decoration: none;
  margin-left: 6px;
}

@media (max-width: 900px) {
  .auth-left { display: none; }
  .auth-right { width: 100%; border-left: none; }
}
</style>
