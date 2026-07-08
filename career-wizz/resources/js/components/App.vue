<template>
  <div id="app">
    <nav class="navbar" v-if="!isDashboard">
      <div class="nav-left">
        <div class="logo-container">
          <img src="/storage/logo-v1.jpg" alt="Career Wizz Logo" class="logo-image">
          <span class="logo-text-header">Career <span>Wizz</span></span>
        </div>
      </div>
      <div class="nav-right">
        <!-- Add any navigation items here if needed -->
      </div>
    </nav>
    <main>
      <router-view />
    </main>
  </div>
</template>

<script>
export default {
  name: 'App',
  computed: {
    isDashboard() {
      return this.$route.name === 'Dashboard'
    }
  }
}
</script>

<style>
* {
  font-family: 'Arial', sans-serif;
}

main {
  padding: 0; /* Remove padding since auth forms have their own styling */
}
</style>