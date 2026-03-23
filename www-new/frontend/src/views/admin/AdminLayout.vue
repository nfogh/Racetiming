<template>
  <div class="admin-layout">
    <nav class="admin-sidebar">
      <RouterLink to="/admin/races">Races</RouterLink>
      <RouterLink to="/admin/runners">Runners</RouterLink>
      <RouterLink to="/admin/numbers">Numbers</RouterLink>
      <RouterLink to="/admin/tags">RFID Tags</RouterLink>
      <RouterLink to="/admin/events">Events</RouterLink>
      <RouterLink to="/admin/teams">Teams</RouterLink>
      <RouterLink to="/admin/permissions">Permissions</RouterLink>
    </nav>
    <div class="admin-content">
      <RouterView />
    </div>
  </div>
</template>
