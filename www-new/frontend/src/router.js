import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from './stores/auth'

import RaceList from './views/RaceList.vue'
import RaceView from './views/RaceView.vue'
import LoginView from './views/LoginView.vue'
import AdminLayout from './views/admin/AdminLayout.vue'
import AdminRaces from './views/admin/AdminRaces.vue'
import AdminRunners from './views/admin/AdminRunners.vue'
import AdminNumbers from './views/admin/AdminNumbers.vue'
import AdminTags from './views/admin/AdminTags.vue'
import AdminEvents from './views/admin/AdminEvents.vue'
import AdminPermissions from './views/admin/AdminPermissions.vue'
import AdminTeams from './views/admin/AdminTeams.vue'

const routes = [
  { path: '/', component: RaceList },
  { path: '/race/:id', component: RaceView },
  { path: '/login', component: LoginView },
  {
    path: '/admin',
    component: AdminLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/admin/races' },
      { path: 'races', component: AdminRaces },
      { path: 'runners', component: AdminRunners },
      { path: 'numbers', component: AdminNumbers },
      { path: 'tags', component: AdminTags },
      { path: 'events', component: AdminEvents },
      { path: 'permissions', component: AdminPermissions },
      { path: 'teams', component: AdminTeams }
    ]
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.checked) await auth.check()
  if (to.meta.requiresAuth && !auth.loggedin) return '/login'
})

export default router
