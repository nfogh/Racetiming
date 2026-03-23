<template>
  <nav class="topnav">
    <RouterLink to="/" class="brand">🏁 Race Timing</RouterLink>
    <div class="nav-links">
      <RouterLink to="/">Races</RouterLink>
      <RouterLink to="/admin">Admin</RouterLink>
    </div>
    <div class="spacer"></div>
    <div class="nav-links">
      <template v-if="auth.loggedin">
        <span style="color: var(--text-dim); font-size:0.85rem">{{ auth.username }}</span>
        <button class="btn btn-ghost btn-sm" @click="logout">Log out</button>
      </template>
      <RouterLink v-else to="/login" class="btn btn-ghost btn-sm">Log in</RouterLink>
    </div>
  </nav>
  <RouterView />
</template>

<script setup>
import { useAuthStore } from './stores/auth'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()

async function logout() {
  await auth.logout()
  router.push('/')
}
</script>
