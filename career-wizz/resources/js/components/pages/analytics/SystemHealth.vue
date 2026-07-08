<template>
  <div class="analytics-container">
    <div class="export-header">
      <button @click="exportToCSV" class="export-btn">Export CSV</button>
    </div>

    <!-- System Overview Cards -->
    <div class="metrics-grid">
      <div class="metric-card">
        <div class="metric-icon">💾</div>
        <div class="metric-content">
          <h3>Storage Usage</h3>
          <div class="metric-value">{{ formatStorageUsage(storageUsage) }}%</div>
          <div class="metric-change">{{ usedStorage }} {{ usedStorageUnit }} / {{ totalStorage }}</div>
        </div>
      </div>
      
      <div class="metric-card">
        <div class="metric-icon">⚠️</div>
        <div class="metric-content">
          <h3>Error Rate</h3>
          <div class="metric-value">{{ errorRate }}%</div>
          <div class="metric-change" :class="{ 'positive': errorRate < 3, 'negative': errorRate > 5 }">
            {{ errorRate < 3 ? 'Good' : errorRate > 5 ? 'High' : 'Acceptable' }}
          </div>
        </div>
      </div>
    </div>

    <!-- Error Monitoring Section -->
    <div class="system-health-section">
      <div class="section-header">
        <h3>Technical Errors & Issues</h3>
      </div>
      
      <div class="error-summary">
        <div class="error-card critical">
          <span class="error-count">{{ criticalErrors }}</span>
          <span class="error-label">Critical</span>
        </div>
        <div class="error-card warning">
          <span class="error-count">{{ warningErrors }}</span>
          <span class="error-label">Warnings</span>
        </div>
        <div class="error-card info">
          <span class="error-count">{{ infoErrors }}</span>
          <span class="error-label">Info</span>
        </div>
      </div>

      <div class="error-list">
        <div v-if="loadingErrors" class="loading-message">Loading errors...</div>
        <div v-else-if="recentErrors.length === 0" class="no-errors-message">No errors found</div>
        <div v-else v-for="error in recentErrors" :key="error.id" class="error-item" :class="error.severity">
          <div class="error-header">
            <span class="error-type">{{ error.type }}</span>
            <span class="error-time">{{ error.time }}</span>
          </div>
          <div class="error-message">{{ error.message }}</div>
          <div class="error-details">
            <span class="error-user" v-if="error.userId">User: {{ error.userId }}</span>
            <span class="error-file" v-if="error.file">File: {{ error.file }}</span>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script>
import { getAuthHeaders } from '../../../utils/auth.js'
import { exportToCSV, prepareSystemHealthData } from '../../../utils/export.js'

export default {
  name: 'SystemHealth',
  data() {
    return {
      storageUsage: 0,
      usedStorage: '0',
      usedStorageUnit: 'B',
      totalStorage: '5 GB',
      errorRate: 0,
      criticalErrors: 0,
      warningErrors: 0,
      infoErrors: 0,
      recentErrors: [],
      loadingErrors: false
    }
  },
  mounted() {
    this.loadData()
  },
  methods: {
    async loadData() {
      // Fetch both APIs in parallel for faster loading
      await Promise.all([
        this.fetchStorageUsage(),
        this.fetchSystemLogs()
      ])
    },
    
    async fetchStorageUsage() {
      try {
        const response = await fetch('/api/memory-size/usage', {
          method: 'GET',
          headers: getAuthHeaders()
        })
        
        if (!response.ok) return
        
        const result = await response.json()
        
        if (result.success && result.data) {
          this.storageUsage = result.data.usage_percentage || 0
          this.usedStorage = result.data.used_storage || 0
          this.usedStorageUnit = result.data.used_storage_unit || 'B'
          this.totalStorage = result.data.total_storage_gb ? `${result.data.total_storage_gb} GB` : '5 GB'
        }
      } catch (error) {
        console.error('Storage fetch error:', error)
      }
    },
    
    async fetchSystemLogs() {
      this.loadingErrors = true
      try {
        const response = await fetch('/api/system-logs/all?per_page=20', {
          method: 'GET',
          headers: getAuthHeaders()
        })
        
        if (!response.ok) return
        
        const result = await response.json()
        
        if (result.success) {
          // Use pre-calculated statistics from backend
          if (result.error_statistics) {
            this.errorRate = result.error_statistics.error_percentage || 0
            this.criticalErrors = result.error_statistics.critical || 0
            this.warningErrors = result.error_statistics.warnings || 0
            this.infoErrors = result.error_statistics.info || 0
          }
          
          // Process logs efficiently
          if (result.logs && result.logs.length > 0) {
            this.processSystemLogs(result.logs)
          } else {
            this.recentErrors = []
          }
        }
      } catch (error) {
        console.error('Logs fetch error:', error)
        this.recentErrors = []
      } finally {
        this.loadingErrors = false
      }
    },
    
    processSystemLogs(logs) {
      // Optimize: Pre-calculate time strings during processing
      const now = Date.now()
      
      this.recentErrors = logs.map(log => {
        const logData = log.data || {}
        const type = logData.type || 'info'
        const timestamp = logData.created_at ? new Date(logData.created_at).getTime() : now
        
        return {
          id: log.id,
          type: logData.title || 'Unknown Error',
          message: logData.error_description || 'No description',
          severity: type === 'critical' ? 'critical' : type === 'warnings' ? 'warning' : 'info',
          time: this.calculateTimeAgo(now - timestamp),
          userId: logData.user_id || null,
          file: null
        }
      })
    },
    
    calculateTimeAgo(diff) {
      if (diff < 60000) return 'Just now'
      if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`
      if (diff < 86400000) return `${Math.floor(diff / 3600000)}h ago`
      return `${Math.floor(diff / 86400000)}d ago`
    },
    formatStorageUsage(value) {
      return Number(value).toFixed(4)
    },
    exportToCSV() {
      const data = prepareSystemHealthData(
        this.storageUsage,
        this.usedStorage,
        this.usedStorageUnit,
        this.totalStorage,
        this.errorRate,
        this.criticalErrors,
        this.warningErrors,
        this.infoErrors,
        this.recentErrors
      )
      exportToCSV(data, 'system-health.csv')
    }
  }
}
</script>