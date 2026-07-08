<template>
  <div class="analytics-container">
    <div class="export-header">
      <button @click="exportToCSV" class="export-btn">Export CSV</button>
    </div>
    <div v-if="loading" class="loading-message">Loading demographics data...</div>
    <div v-if="error" class="error-message">{{ error }}</div>

    <!-- Geographic Distribution Section -->
    <div class="analytics-section" v-if="!loading && !error">
      <h2>Geographic Distribution</h2>
      <div class="charts-section">
        <!-- Top Countries Chart -->
        <div class="chart-container">
          <h3>Users by Country</h3>
          <div class="chart-placeholder" v-if="countries.length > 0">
            <div class="chart-bars">
              <div 
                v-for="(country, index) in countries" 
                :key="index"
                class="chart-bar" 
                :style="{ height: getBarHeight(country.count, maxCountryCount) + '%' }"
              >
                <span class="bar-value">{{ formatNumber(country.count) }}</span>
              </div>
            </div>
            <div class="chart-labels">
              <span v-for="(country, index) in countries" :key="index">{{ country.name }}</span>
            </div>
          </div>
          <div v-else class="no-data">No country data available</div>
        </div>

        <!-- Top Cities -->
        <div class="chart-container">
          <h3>Top Cities</h3>
          <div class="city-list" v-if="cities.length > 0">
            <div 
              v-for="(city, index) in cities" 
              :key="index"
              class="city-item"
            >
              <div class="city-info">
                <span class="city-name">{{ city.city }}, {{ city.country }}</span>
                <span class="city-users">{{ formatNumber(city.count) }} users</span>
              </div>
              <div class="city-percentage">{{ city.percentage }}%</div>
            </div>
          </div>
          <div v-else class="no-data">No city data available</div>
        </div>
      </div>
    </div>

    <!-- Subscription Popularity by Region -->
    <div class="analytics-section">
      <h2>Subscription Popularity by Region</h2>
      <div class="subscription-grid">
        <div class="subscription-card">
          <h3>UK Market</h3>
          <div class="subscription-stats">
            <div class="stat-item">
              <span class="stat-label">Total Users</span>
              <span class="stat-value">5,781</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Premium Users</span>
              <span class="stat-value">1,847 (32%)</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Monthly Revenue</span>
              <span class="stat-value">£18,470</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Conversion Rate</span>
              <span class="stat-value">32.0%</span>
            </div>
          </div>
        </div>

        <div class="subscription-card">
          <h3>Pakistan Market</h3>
          <div class="subscription-stats">
            <div class="stat-item">
              <span class="stat-label">Total Users</span>
              <span class="stat-value">2,847</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Premium Users</span>
              <span class="stat-value">654 (23%)</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Monthly Revenue</span>
              <span class="stat-value">PKR 654,000</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Conversion Rate</span>
              <span class="stat-value">23.0%</span>
            </div>
          </div>
        </div>

        <div class="subscription-card">
          <h3>USA Market</h3>
          <div class="subscription-stats">
            <div class="stat-item">
              <span class="stat-label">Total Users</span>
              <span class="stat-value">1,234</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Premium Users</span>
              <span class="stat-value">432 (35%)</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Monthly Revenue</span>
              <span class="stat-value">$8,640</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Conversion Rate</span>
              <span class="stat-value">35.0%</span>
            </div>
          </div>
        </div>

        <div class="subscription-card">
          <h3>Canada Market</h3>
          <div class="subscription-stats">
            <div class="stat-item">
              <span class="stat-label">Total Users</span>
              <span class="stat-value">987</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Premium Users</span>
              <span class="stat-value">298 (30%)</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Monthly Revenue</span>
              <span class="stat-value">CAD 5,960</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Conversion Rate</span>
              <span class="stat-value">30.2%</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { getAuthHeaders } from '../../../utils/auth.js'
import { exportToCSV, prepareDemographicsData } from '../../../utils/export.js'

export default {
  name: 'UserDemographics',
  data() {
    return {
      loading: true,
      error: null,
      countries: [],
      cities: [],
      maxCountryCount: 0
    }
  },
  mounted() {
    this.fetchDemographicsData()
  },
  methods: {
    async fetchDemographicsData() {
      this.loading = true
      this.error = null

      const cacheKey = 'analytics:user-demographics'
      const cached = localStorage.getItem(cacheKey)
      if (cached) {
        try {
          const parsed = JSON.parse(cached)
          this.countries = parsed.countries || []
          this.cities = parsed.cities || []
          this.calculateMaxCountryCount()
          this.loading = false
        } catch (_) {}
      }

      try {
        const controller = new AbortController()
        const timeout = setTimeout(() => controller.abort(), 10000)
        const response = await fetch('/api/analytics/user-demographics', {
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
          this.countries = result.data.countries || []
          this.cities = result.data.cities || []
          this.calculateMaxCountryCount()
          try { 
            localStorage.setItem(cacheKey, JSON.stringify(result.data)) 
          } catch (_) {}
        } else {
          throw new Error(result.message || 'Failed to fetch demographics data')
        }
      } catch (error) {
        if (!localStorage.getItem(cacheKey)) {
          this.error = error.message || 'Failed to load demographics data'
        }
      } finally {
        this.loading = false
      }
    },
    calculateMaxCountryCount() {
      if (this.countries.length === 0) {
        this.maxCountryCount = 0
        return
      }
      this.maxCountryCount = Math.max(...this.countries.map(c => c.count))
    },
    getBarHeight(count, max) {
      if (max === 0) return 0
      return Math.max((count / max) * 100, 5)
    },
    formatNumber(num) {
      return new Intl.NumberFormat('en-US').format(num)
    },
    exportToCSV() {
      const data = prepareDemographicsData(this.countries, this.cities)
      exportToCSV(data, 'user-demographics.csv')
    }
  }
}
</script>
