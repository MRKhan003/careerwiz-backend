<template>
  <div class="analytics-container">
    <div class="export-header">
      <button @click="exportToCSV" class="export-btn">Export CSV</button>
    </div>
    <!-- Loading State -->
    <div v-if="loading" class="loading-container">
      <div class="loading-spinner"></div>
      <p>Loading analytics data...</p>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="error-container">
      <div class="error-icon">⚠️</div>
      <h3>Error Loading Data</h3>
      <p>{{ error }}</p>
      <button @click="fetchAnalyticsData" class="retry-button">Retry</button>
    </div>

    <!-- Analytics Content -->
    <div v-else>
      <!-- Key Metrics Cards -->
      <div class="metrics-grid">
        <div class="metric-card">
          <div class="metric-icon">👥</div>
          <div class="metric-content">
            <h3>Total Signups</h3>
            <div class="metric-value">{{ formatNumber(analyticsData.metrics.total_signups) }}</div>
          </div>
        </div>

        <div class="metric-card">
          <div class="metric-icon">📅</div>
          <div class="metric-content">
            <h3>Daily Active Users</h3>
            <div class="metric-value">{{ formatNumber(analyticsData.metrics.daily_active_users) }}</div>
          </div>
        </div>

        <div class="metric-card">
          <div class="metric-icon">📊</div>
          <div class="metric-content">
            <h3>Monthly Active Users</h3>
            <div class="metric-value">{{ formatNumber(analyticsData.metrics.monthly_active_users) }}</div>
          </div>
        </div>

        <div class="metric-card">
          <div class="metric-icon">⏱️</div>
          <div class="metric-content">
            <h3>Avg. Session Time</h3>
            <div class="metric-value">{{ analyticsData.metrics.avg_session_time }}</div>
          </div>
        </div>
      </div>

      <!-- User Retention Section -->
      <div class="analytics-section">
        <h2>User Retention Analysis</h2>
        <div class="retention-grid">
          <div class="retention-card">
            <h3>New vs Returning Users</h3>
            <div class="retention-stats">
              <div class="stat-item">
                <span class="stat-label">New Users</span>
                <span class="stat-value">{{ formatNumber(analyticsData.retention_analysis.new_vs_returning.new_users) }} ({{ analyticsData.retention_analysis.new_vs_returning.new_users_percentage }}%)</span>
              </div>
              <div class="stat-item">
                <span class="stat-label">Returning Users</span>
                <span class="stat-value">{{ formatNumber(analyticsData.retention_analysis.new_vs_returning.returning_users) }} ({{ analyticsData.retention_analysis.new_vs_returning.returning_users_percentage }}%)</span>
              </div>
            </div>
          </div>

          <div class="retention-card">
            <h3>Retention Rates</h3>
            <div class="retention-stats">
              <div class="stat-item">
                <span class="stat-label">1 Week Retention</span>
                <span class="stat-value">{{ analyticsData.retention_analysis.retention_rates.one_week_retention }}%</span>
              </div>
              <div class="stat-item">
                <span class="stat-label">1 Month Retention</span>
                <span class="stat-value">{{ analyticsData.retention_analysis.retention_rates.one_month_retention }}%</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Drop-off Analysis -->
      <div class="analytics-section">
        <h2>User Journey Drop-off Points</h2>
        <div class="dropoff-funnel">
          <div v-for="step in analyticsData.dropoff_funnel" :key="step.step" class="funnel-step">
            <div class="step-number">{{ step.step }}</div>
            <div class="step-content">
              <h4>{{ step.title }}</h4>
              <div class="step-metrics">
                <span class="step-users">{{ formatNumber(step.users) }} users</span>
                <span class="step-percentage">{{ step.percentage }}%</span>
              </div>
            </div>
          </div>
          
          <div v-if="index < analyticsData.dropoff_funnel.length - 1" v-for="(step, index) in analyticsData.dropoff_funnel" :key="`arrow-${index}`" class="funnel-arrow">↓</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { getAuthHeaders } from '../../../utils/auth.js'
import { exportToCSV, prepareUserGrowthData } from '../../../utils/export.js'

export default {
  name: 'UserGrowthEngagement',
  data() {
    return {
      loading: true,
      error: null,
      analyticsData: {
        metrics: {
          total_signups: 0,
          daily_active_users: 0,
          monthly_active_users: 0,
          avg_session_time: '0m 0s'
        },
        retention_analysis: {
          new_vs_returning: {
            new_users: 0,
            new_users_percentage: 0,
            returning_users: 0,
            returning_users_percentage: 0
          },
          retention_rates: {
            one_week_retention: 0,
            one_month_retention: 0
          }
        },
        dropoff_funnel: []
      }
    }
  },
  mounted() {
    this.fetchAnalyticsData()
  },
  methods: {
    async fetchAnalyticsData() {
      this.loading = true
      this.error = null
      const cacheKey = 'analytics:user-growth-engagement'
      const cached = localStorage.getItem(cacheKey)
      if (cached) {
        try {
          const parsed = JSON.parse(cached)
          this.analyticsData = parsed
          this.loading = false
        } catch (_) {}
      }

      try {
        const controller = new AbortController()
        const timeout = setTimeout(() => controller.abort(), 10000)
        const response = await fetch('/api/analytics/user-growth-engagement', {
          method: 'GET',
          headers: getAuthHeaders(),
          signal: controller.signal
        })
        clearTimeout(timeout)
        
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`)
        }
        
        const result = await response.json()
        
        if (result.success) {
          this.analyticsData = result.data
          try { localStorage.setItem(cacheKey, JSON.stringify(result.data)) } catch (_) {}
        } else {
          throw new Error(result.message || 'Failed to fetch analytics data')
        }
      } catch (error) {
        if (!cached) {
          this.error = error.message || 'Failed to load analytics data'
        }
      } finally {
        this.loading = false
      }
    },
    formatNumber(num) {
      if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M'
      } else if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K'
      }
      return num.toLocaleString()
    },
    exportToCSV() {
      const data = prepareUserGrowthData(this.analyticsData)
      exportToCSV(data, 'user-growth-engagement.csv')
    }
  }
}
</script>
