<template>
  <div class="auth-page">

    <div class="auth-bg">
      <div class="glow glow-1"></div>
      <div class="glow glow-2"></div>
    </div>

    <div class="auth-container">

      <div class="auth-left">
        <div class="brand">
          <span class="brand-icon"><svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10 10 10 0 0 1-10 10 10 10 0 0 1-10-10A10 10 0 0 1 12 2Z"/><path d="M12 12 7.5 7.5"/><path d="m12 12 4.5 4.5"/><path d="m12 12-4.5 4.5"/><path d="m12 12 4.5-4.5"/><path d="M12 2v20"/><path d="M2 12h20"/></svg></span>
          <h1 class="brand-name">Fantasy<span>HNL</span></h1>
        </div>
        <p class="brand-tagline">Složi svoju momčad, osvoji ligu.</p>

        <div class="features">
          <div class="feature" v-for="f in features" :key="f.icon">
            <span class="feature-icon">{{ f.icon }}</span>
            <div>
              <div class="feature-title">{{ f.title }}</div>
              <div class="feature-desc">{{ f.desc }}</div>
            </div>
          </div>
        </div>
      </div>


      <div class="auth-right">
        <div class="auth-card">
          <h2 class="auth-title">Dobrodošli natrag</h2>
          <p class="auth-sub">Prijavite se za nastavak</p>

          <form @submit.prevent="handleLogin" class="auth-form">
            <div class="form-group">
              <label class="form-label">Email adresa</label>
              <input
                id="login-email"
                v-model="email"
                type="email"
                class="form-input"
                placeholder="vas@email.com"
                required
                autocomplete="email"
              />
            </div>

            <div class="form-group">
              <label class="form-label">Lozinka</label>
              <input
                id="login-password"
                v-model="password"
                type="password"
                class="form-input"
                placeholder="••••••••"
                required
                autocomplete="current-password"
              />
            </div>

            <div class="alert alert-error" v-if="error">
              {{ error }}
            </div>

            <button id="login-submit" type="submit" class="btn btn-primary btn-full btn-lg" :disabled="loading">
              <span v-if="loading" class="spinner" style="width:20px;height:20px;border-width:2px"></span>
              <span v-else>Prijava →</span>
            </button>
          </form>

          <div class="demo-hint">
            <span>Demo račun:</span>
            <button class="btn btn-ghost btn-sm" @click="fillDemo">Ispuni automatski</button>
          </div>

          <div class="auth-switch">
            Nemaš račun?
            <RouterLink to="/register">Registriraj se</RouterLink>
          </div>
          <div class="auth-switch" style="margin-top:8px;">
            <RouterLink to="/pregled-igraca">Pogledaj igrače kao gost →</RouterLink>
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

const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

const features = [
  { icon: '-', title: 'Natječi se u ligi', desc: 'Boduj tjedno i penje se na ljestvici' },
  { icon: '-', title: 'Složi momčad', desc: 'Biraj igrače HNL-a s budžetom od 100M' },
  { icon: '-', title: 'Trguj igračima', desc: 'Kupi i prodaj igrače svaki tjedan' },
  { icon: '-', title: 'Prati statistike', desc: 'Detaljna analiza nastupa igrača' },
]

async function handleLogin() {
  error.value = ''
  loading.value = true
  try {
    await auth.login(email.value, password.value)
    router.push('/dashboard')
  } catch (e) {
    error.value = e.response?.data?.greska || e.message
  } finally {
    loading.value = false
  }
}

function fillDemo() {
  email.value = 'admin@ff.hr'
  password.value = 'admin123'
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
  width: 600px;
  height: 600px;
  background: var(--accent-green);
  top: -200px;
  left: -200px;
}

.glow-2 {
  width: 400px;
  height: 400px;
  background: var(--accent-blue);
  bottom: -100px;
  right: 200px;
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
  background: linear-gradient(135deg, rgba(0,208,132,0.05) 0%, transparent 60%);
}

.brand {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 16px;
}

.brand-icon { font-size: 3.5rem; filter: drop-shadow(0 0 20px rgba(0,208,132,0.6)); }

.brand-name {
  font-family: 'Outfit', sans-serif;
  font-size: 2.5rem;
  font-weight: 800;
  color: var(--text-primary);
  line-height: 1;
}

.brand-name span { color: var(--accent-green); }

.brand-tagline {
  font-size: 1.2rem;
  color: var(--text-secondary);
  margin-bottom: 48px;
}

.features {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.feature {
  display: flex;
  align-items: flex-start;
  gap: 16px;
}

.feature-icon {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--accent-green);
  width: 20px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.feature-title {
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 4px;
}

.feature-desc {
  font-size: 0.875rem;
  color: var(--text-secondary);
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
  margin-bottom: 32px;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-bottom: 24px;
}

.demo-hint {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  background: rgba(245, 158, 11, 0.08);
  border: 1px solid rgba(245, 158, 11, 0.2);
  border-radius: var(--radius-md);
  font-size: 0.875rem;
  color: var(--accent-gold);
  margin-bottom: 20px;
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

.auth-switch a:hover { text-decoration: underline; }

@media (max-width: 900px) {
  .auth-left { display: none; }
  .auth-right { width: 100%; border-left: none; }
}
</style>
