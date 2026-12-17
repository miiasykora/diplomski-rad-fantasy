import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      redirect: '/dashboard'
    },
    {
      path: '/login',
      name: 'Login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guest: true }
    },
    {
      path: '/register',
      name: 'Register',
      component: () => import('@/views/RegisterView.vue'),
      meta: { guest: true }
    },
    {
      path: '/pregled-igraca',
      name: 'PublicPlayers',
      component: () => import('@/views/PublicPlayersView.vue')
    },
    {
      path: '/dashboard',
      name: 'Dashboard',
      component: () => import('@/views/DashboardView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/moja-momcad',
      name: 'MyTeam',
      component: () => import('@/views/MyTeamView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/triste',
      name: 'Transfer',
      component: () => import('@/views/TransferView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/liga',
      name: 'League',
      component: () => import('@/views/LeagueView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/statistike',
      name: 'Statistics',
      component: () => import('@/views/StatisticsView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/admin',
      name: 'Admin',
      component: () => import('@/views/AdminView.vue'),
      meta: { requiresAuth: true, requiresAdmin: true }
    }
  ]
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isLoggedIn) {
    next('/login')
  } else if (to.meta.requiresAdmin && auth.user?.uloga !== 'admin') {
    next('/dashboard')
  } else if (to.meta.guest && auth.isLoggedIn) {
    next('/dashboard')
  } else {
    next()
  }
})

export default router
