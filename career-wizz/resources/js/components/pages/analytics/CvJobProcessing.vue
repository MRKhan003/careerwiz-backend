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

    <!-- Main Content -->
    <div v-else>
      <!-- Key Metrics Cards -->
      <div class="metrics-grid">
        <div class="metric-card">
          <div class="metric-icon">📄</div>
          <div class="metric-content">
            <h3>Daily CV Uploads</h3>
            <div class="metric-value">{{ analyticsData.daily_cv_uploads?.average_daily || 0 }}</div>
            <div class="metric-subtitle">Avg per day</div>
          </div>
        </div>
        
        <div class="metric-card">
          <div class="metric-icon">🔗</div>
          <div class="metric-content">
            <h3>Job Links Processed</h3>
            <div class="metric-value">{{ analyticsData.job_link_processing || 0 }}</div>
            <div class="metric-subtitle">Total processed</div>
          </div>
        </div>
        
        <div class="metric-card">
          <div class="metric-icon">📈</div>
          <div class="metric-content">
            <h3>Conversion Rate</h3>
            <div class="metric-value">{{ analyticsData.conversion_rate || 0 }}%</div>
            <div class="metric-subtitle">Success rate</div>
          </div>
        </div>
        
        <div class="metric-card">
          <div class="metric-icon">🎯</div>
          <div class="metric-content">
            <h3>Applications Generated</h3>
            <div class="metric-value">{{ analyticsData.applications_generated || 0 }}</div>
            <div class="metric-subtitle">Total applications</div>
          </div>
        </div>
      </div>

    <!-- Charts Section -->
    <div class="charts-section">
      <!-- CV Uploads Over Time -->
      <div class="chart-container">
        <h3>CV Uploads Over Time</h3>
        <div class="chart-tabs">
          <button 
            v-for="period in timePeriods" 
            :key="period"
            :class="['tab-btn', { active: selectedPeriod === period }]"
            @click="selectedPeriod = period"
          >
            {{ period }}
          </button>
        </div>
        <div class="chart-placeholder">
          <div class="chart-bars">
            <div 
              v-for="(value, index) in getChartData()" 
              :key="index"
              class="chart-bar"
              :style="{ height: `${value}%` }"
            >
              <span class="bar-value">{{ getBarValue(index) }}</span>
            </div>
          </div>
          <div class="chart-labels">
            <span v-for="(label, index) in getChartLabels()" :key="index">{{ label }}</span>
          </div>
        </div>
      </div>

      <!-- Busiest Times -->
      <div class="chart-container">
        <h3>Busiest Upload Times</h3>
        <div class="time-chart">
          <div 
            v-for="(count, time) in analyticsData.busiest_times || {}" 
            :key="time"
            class="time-slot"
          >
            <div class="time-label">{{ time }}</div>
            <div class="time-bar">
              <div 
                class="time-fill"
                :style="{ width: `${(count / maxBusyTime) * 100}%` }"
              ></div>
            </div>
            <div class="time-count">{{ count }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Popular Job Sectors -->
    <div class="sectors-section">
      <h3>Popular Job Sectors</h3>
      <div class="sectors-grid">
        <div 
          v-for="sector in (analyticsData.sector_stats || [])" 
          :key="sector.name"
          class="sector-card"
        >
          <div class="sector-header">
            <span class="sector-icon">{{ getSectorIcon(sector.name) }}</span>
            <h4>{{ sector.name }}</h4>
          </div>
          <div class="sector-stats">
            <div class="sector-stat">
              <span class="stat-label">Applications:</span>
              <span class="stat-value">{{ sector.applications }}</span>
            </div>
            <div class="sector-stat">
              <span class="stat-label">Percentage:</span>
              <span class="stat-value">{{ sector.percentage }}%</span>
            </div>
          </div>
          <div class="sector-progress">
            <div 
              class="progress-bar"
              :style="{ width: `${sector.percentage}%` }"
            ></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Country-wise Statistics -->
    <div class="sectors-section">
      <h3>Country-wise Processing Statistics</h3>
      <div class="country-grid">
        <div 
          v-for="country in (analyticsData.country_stats || [])" 
          :key="country.country"
          class="country-card"
        >
          <div class="country-header">
            <span class="country-icon">🌍</span>
            <h4>{{ country.country }}</h4>
          </div>

          <div class="country-steps">
            <div class="step-item">
              <div class="step-header">
                <span class="step-icon">📄</span>
                <span class="step-name">CV Upload</span>
              </div>
              <div class="step-stats">
                <div class="step-counts">
                  <span class="step-total">Total: {{ country.cv_uploads.total }}</span>
                  <span class="step-percentage">{{ country.cv_uploads.percentage }}%</span>
                </div>
              </div>
              <div class="step-progress">
                <div 
                  class="progress-bar"
                  :style="{ width: `${country.cv_uploads.percentage}%` }"
                ></div>
              </div>
            </div>

            <div class="step-item">
              <div class="step-header">
                <span class="step-icon">🔗</span>
                <span class="step-name">Job Link Processing</span>
              </div>
              <div class="step-stats">
                <div class="step-counts">
                  <span class="step-total">Total: {{ country.job_link_processing.total }}</span>
                  <span class="step-percentage">{{ country.job_link_processing.percentage }}%</span>
                </div>
              </div>
              <div class="step-progress">
                <div 
                  class="progress-bar"
                  :style="{ width: `${country.job_link_processing.percentage}%` }"
                ></div>
              </div>
            </div>

            <div class="step-item">
              <div class="step-header">
                <span class="step-icon">🎯</span>
                <span class="step-name">Application Submission</span>
              </div>
              <div class="step-stats">
                <div class="step-counts">
                  <span class="step-total">Total: {{ country.application_submission.total }}</span>
                  <span class="step-percentage">{{ country.application_submission.percentage }}%</span>
                </div>
              </div>
              <div class="step-progress">
                <div 
                  class="progress-bar"
                  :style="{ width: `${country.application_submission.percentage}%` }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    </div>
  </div>
</template>

<script>
import { getAuthHeaders } from '../../../utils/auth.js'
import { exportToCSV, prepareCvJobProcessingData } from '../../../utils/export.js'

export default {
  name: 'CvJobProcessing',
  data() {
    return {
      loading: true,
      error: null,
      analyticsData: {},
      selectedPeriod: 'Week',
      timePeriods: ['Day', 'Week', 'Month'],
      
    }
  },
  computed: {
    maxBusyTime() {
      const busyTimes = this.analyticsData.busiest_times || {}
      const values = Object.values(busyTimes)
      return values.length > 0 ? Math.max(...values) : 1
    }
  },
  async mounted() {
    await this.fetchAnalytics()
  },
  methods: {
    async fetchAnalytics() {
      try {
        this.loading = true
        this.error = null

        const cacheKey = 'analytics:cv-job-processing'
        const cached = localStorage.getItem(cacheKey)
        if (cached) {
          try {
            const parsed = JSON.parse(cached)
            this.analyticsData = parsed
            this.loading = false
          } catch (_) {}
        }

        const controller = new AbortController()
        const timeout = setTimeout(() => controller.abort(), 10000)
        const response = await fetch('/api/analytics/cv-job-processing', {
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
      } catch (err) {
        if (!localStorage.getItem('analytics:cv-job-processing')) {
          this.error = err.message || 'Failed to load analytics data'
        }
      } finally {
        this.loading = false
      }
    },
    getChartData() {
      const cvUploadsOverTime = this.analyticsData.cv_uploads_over_time || {}
      const data = cvUploadsOverTime[this.selectedPeriod.toLowerCase()] || []
      const maxValue = Math.max(...data, 1)
      return data.map(value => (value / maxValue) * 100)
    },
    getChartLabels() {
      const cvUploadsOverTime = this.analyticsData.cv_uploads_over_time || {}
      const labels = {
        day: cvUploadsOverTime.day_labels || [],
        week: cvUploadsOverTime.week_labels || [],
        month: cvUploadsOverTime.month_labels || []
      }
      return labels[this.selectedPeriod.toLowerCase()] || []
    },
    getBarValue(index) {
      const cvUploadsOverTime = this.analyticsData.cv_uploads_over_time || {}
      const data = cvUploadsOverTime[this.selectedPeriod.toLowerCase()] || []
      return data[index] || 0
    },
    getSectorIcon(name) {
      const map = {
        IT: '💻',
        Health: '🏥',
        Law: '⚖️',
        Educational: '📚',
        Finance: '💰',
        others: '📦'
      }
      return map[name] || '📦'
    },
    exportToCSV() {
      const data = prepareCvJobProcessingData(this.analyticsData)
      exportToCSV(data, 'cv-job-processing.csv')
    }
  }
}
</script>

<style scoped>
.metric-subtitle {
  font-size: 0.8rem;
  color: #666;
  margin-top: 0.25rem;
}

.country-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(18.75rem, 1fr));
  gap: 1rem;
}

.country-card {
  border: 0.0625rem solid #e2e8f0;
  border-radius: 0.5rem;
  padding: 1rem;
  transition: all 0.2s ease;
}

.country-card:hover {
  border-color: #069285;
  box-shadow: 0 0.125rem 0.5rem rgba(6, 146, 133, 0.1);
}

.country-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.country-icon {
  font-size: 1.5rem;
}

.country-header h4 {
  color: #1e293b;
  font-size: 1rem;
  font-weight: 600;
  margin: 0;
}

.country-steps {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.step-item {
  margin-bottom: 1rem;
  padding-bottom: 1rem;
  border-bottom: 0.0625rem solid #e2e8f0;
}

.step-item:last-child {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.step-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
}

.step-icon {
  font-size: 1.25rem;
}

.step-name {
  font-weight: 600;
  color: #1e293b;
  font-size: 0.9rem;
}

.step-stats {
  margin-bottom: 0.5rem;
}

.step-counts {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.5rem;
}

.step-total {
  font-size: 0.8rem;
  color: #64748b;
}

.step-percentage {
  font-weight: 600;
  color: #1e293b;
  font-size: 0.9rem;
}

.step-progress {
  height: 0.375rem;
  background: #e2e8f0;
  border-radius: 0.1875rem;
  overflow: hidden;
  margin-top: 0.5rem;
}

.step-progress .progress-bar {
  height: 100%;
  background: #069285;
  transition: width 0.3s ease;
}
</style>
