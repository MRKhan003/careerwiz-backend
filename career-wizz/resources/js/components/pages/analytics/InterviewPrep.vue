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
      <button @click="fetchAnalytics" class="retry-btn">Retry</button>
    </div>

    <!-- Key Metrics Overview -->
    <div v-else class="metrics-grid">
      <div class="metric-card">
        <div class="metric-icon">👥</div>
        <div class="metric-content">
          <h3>Feature Users</h3>
          <div class="metric-value">{{ data.feature_users || 0 }}</div>
        </div>
      </div>
      
      <div class="metric-card">
        <div class="metric-icon">❓</div>
        <div class="metric-content">
          <h3>Avg Questions Generated</h3>
          <div class="metric-value">{{ data.avg_questions_generated || 0 }}</div>
        </div>
      </div>
      
      <div class="metric-card">
        <div class="metric-icon">🎯</div>
        <div class="metric-content">
          <h3>Mock Interviews Completed</h3>
          <div class="metric-value">{{ data.mock_interviews_completed || 0 }}</div>
        </div>
      </div>
      
      <div class="metric-card">
        <div class="metric-icon">⭐</div>
        <div class="metric-content">
          <h3>Avg Feedback Score</h3>
          <div class="metric-value">{{ formatScore(data.avg_feedback_score) }}</div>
        </div>
      </div>
    </div>

    <!-- Mock Interview Attempts -->
    <div class="analytics-section" v-if="!loading && !error">
      <h2>Mock Interview Attempts</h2>
      <div class="retention-grid">
        <div class="retention-card">
          <h3>Attempt Analysis</h3>
          <div class="retention-stats">
            <div class="stat-item">
              <span class="stat-label">Users who attempted</span>
              <span class="stat-value">{{ data.attempts?.users_who_attempted || 0 }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">First attempt success</span>
              <span class="stat-value">{{ data.attempts?.first_attempt_success || 0 }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Required retry</span>
              <span class="stat-value">{{ data.attempts?.required_retry || 0 }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { getAuthHeaders } from '../../../utils/auth.js'
import { exportToCSV, prepareInterviewPrepData } from '../../../utils/export.js'

export default {
  name: 'InterviewPrep'
  ,data() {
    return {
      loading: true,
      error: null,
      data: {}
    }
  }
  ,async mounted() {
    await this.fetchAnalytics()
  }
  ,methods: {
    async fetchAnalytics() {
      try {
        this.loading = true
        this.error = null

        const cacheKey = 'analytics:interview-prep'
        const cached = localStorage.getItem(cacheKey)
        if (cached) {
          try { this.data = JSON.parse(cached) } catch (_) {}
          this.loading = false
        }

        const controller = new AbortController()
        const timeout = setTimeout(() => controller.abort(), 10000)
        const res = await fetch('/api/analytics/interview-prep', {
          method: 'GET',
          headers: getAuthHeaders(),
          signal: controller.signal
        })
        clearTimeout(timeout)
        if (!res.ok) throw new Error(`HTTP ${res.status}`)
        const json = await res.json()
        if (json.success) {
          this.data = json.data
          try { localStorage.setItem(cacheKey, JSON.stringify(json.data)) } catch (_) {}
        } else {
          throw new Error(json.message || 'Failed to load analytics')
        }
      } catch (e) {
        if (!localStorage.getItem('analytics:interview-prep')) {
          this.error = e.message || 'Failed to load analytics data'
        }
      } finally {
        this.loading = false
      }
    }
    ,formatScore(value) {
      const num = Number(value)
      if (!isFinite(num) || num <= 0) return '0/5'
      // Clamp to 0-5 if scores are out of bounds
      const clamped = Math.max(0, Math.min(5, num))
      return `${clamped}/5`
    },
    exportToCSV() {
      const data = prepareInterviewPrepData(this.data)
      exportToCSV(data, 'interview-prep.csv')
    }
  }
}
</script>
