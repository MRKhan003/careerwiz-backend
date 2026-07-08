<template>
  <div class="dashboard-container">
    <!-- Top Header -->
    <div class="dashboard-header">
      <div class="header-left">
        <div class="logo-container">
          <img src="/storage/logo-v1.jpg" alt="Career Wizz Logo" class="logo-image">
          <span class="logo-text">Career <span>Wizz</span> <span class="analytics">Analytics</span></span>
        </div>
      </div>
      <div class="header-right">
        <button @click="handleLogout" class="logout-btn">Logout</button>
      </div>
    </div>
    
    <!-- Sidebar -->
    <div class="sidebar">
      <div class="sidebar-header">
        <h2>Analytics Dashboard</h2>
      </div>
      <nav class="sidebar-nav">
        <ul>
          <li 
            v-for="(menu, index) in menuItems" 
            :key="index"
            :class="{ active: activeMenu === index }"
            @click="setActiveMenu(index)"
          >
            <span class="menu-text">{{ menu.title }}</span>
          </li>
        </ul>
      </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
      <div class="content-header">
        <h1>{{ menuItems[activeMenu].title }}</h1>
      </div>
      
      <!-- Dynamic Component Rendering -->
      <component :is="currentComponent" />
    </div>
  </div>
</template>

<script>
import UserGrowthEngagement from './analytics/UserGrowthEngagement.vue'
import CvJobProcessing from './analytics/CvJobProcessing.vue'
import SubscriptionsRevenue from './analytics/SubscriptionsRevenue.vue'
import MarketingReferrals from './analytics/MarketingReferrals.vue'
import UserDemographics from './analytics/UserDemographics.vue'
import InterviewPrep from './analytics/InterviewPrep.vue'
import SystemHealth from './analytics/SystemHealth.vue'
import { logout } from '../../utils/auth.js'
import '../styles/dashboard.css'

export default {
  name: 'Dashboard',
  components: {
    UserGrowthEngagement,
    CvJobProcessing,
    SubscriptionsRevenue,
    MarketingReferrals,
    UserDemographics,
    InterviewPrep,
    SystemHealth
  },
  data() {
    return {
      activeMenu: 0, // Default to first menu item
      menuItems: [
        {
          title: 'User Growth & Engagement',
          component: 'UserGrowthEngagement'
        },
        {
          title: 'CV & Job Processing',
          component: 'CvJobProcessing'
        },
        {
          title: 'Subscriptions & Revenue',
          component: 'SubscriptionsRevenue'
        },
        {
          title: 'Marketing & Referrals',
          component: 'MarketingReferrals'
        },
        {
          title: 'User Demographics',
          component: 'UserDemographics'
        },
        {
          title: 'Interview Prep',
          component: 'InterviewPrep'
        },
        {
          title: 'System Health',
          component: 'SystemHealth'
        }
      ]
    }
  },
  computed: {
    currentComponent() {
      return this.menuItems[this.activeMenu].component
    }
  },
  methods: {
    setActiveMenu(index) {
      this.activeMenu = index
    },
    getCurrentTime() {
      return new Date().toLocaleString()
    },
    handleLogout() {
      logout()
      this.$router.push('/login')
    }
  }
}
</script>

