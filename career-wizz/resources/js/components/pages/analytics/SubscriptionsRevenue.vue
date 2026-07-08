<template>
  <div class="analytics-container">
    <div class="export-header">
      <button @click="exportToCSV" class="export-btn">Export CSV</button>
    </div>
    <!-- Key Metrics Cards -->
    <div class="metrics-grid">
      <div class="metric-card">
        <div class="metric-icon">👥</div>
        <div class="metric-content">
          <h3>Active Subscribers</h3>
          <div class="metric-value">3,247</div>
        </div>
      </div>
      
      <div class="metric-card">
        <div class="metric-icon">📊</div>
        <div class="metric-content">
          <h3>Average Revenue Per User</h3>
          <div class="metric-value">$14.07</div>
        </div>
      </div>
      
      <div class="metric-card">
        <div class="metric-icon">🔄</div>
        <div class="metric-content">
          <h3>Upgrade Conversion Rate</h3>
          <div class="metric-value">23</div>
        </div>
      </div>
    </div>

    <!-- Plan Breakdown Section -->
    <div class="charts-section">
      <!-- Plan Distribution -->
      <div class="chart-container">
        <h3>Plan Distribution</h3>
        <div class="plan-breakdown">
          <div class="plan-card free">
            <div class="plan-header">
              <span class="plan-icon">🆓</span>
              <h4>Free Plan</h4>
            </div>
            <div class="plan-stats">
              <div class="plan-users">8,456 users</div>
              <div class="plan-percentage">72.3%</div>
            </div>
            <div class="plan-progress">
              <div class="progress-bar" style="width: 72.3%; background: #e2e8f0;"></div>
            </div>
          </div>
          
          <div class="plan-card pro">
            <div class="plan-header">
              <span class="plan-icon">⭐</span>
              <h4>Pro Plan</h4>
            </div>
            <div class="plan-stats">
              <div class="plan-users">2,189 users</div>
              <div class="plan-percentage">18.7%</div>
            </div>
            <div class="plan-progress">
              <div class="progress-bar" style="width: 18.7%; background: #3b82f6;"></div>
            </div>
          </div>
          
          <div class="plan-card premium">
            <div class="plan-header">
              <span class="plan-icon">👑</span>
              <h4>Premium Plan</h4>
            </div>
            <div class="plan-stats">
              <div class="plan-users">1,058 users</div>
              <div class="plan-percentage">9.0%</div>
            </div>
            <div class="plan-progress">
              <div class="progress-bar" style="width: 9.0%; background: #f59e0b;"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Revenue Sources -->
      <div class="chart-container">
        <h3>Revenue Sources</h3>
        <div class="revenue-breakdown">
          <div class="revenue-item">
            <div class="revenue-label">
              <span class="revenue-icon">💳</span>
              <span>Subscriptions</span>
            </div>
            <div class="revenue-bar">
              <div class="revenue-fill" style="width: 78.5%; background: #10b981;"></div>
            </div>
            <div class="revenue-amount">$35,857</div>
          </div>
          
          <div class="revenue-item">
            <div class="revenue-label">
              <span class="revenue-icon">🎫</span>
              <span>Discount Codes</span>
            </div>
            <div class="revenue-bar">
              <div class="revenue-fill" style="width: 15.2%; background: #3b82f6;"></div>
            </div>
            <div class="revenue-amount">$6,943</div>
          </div>
          
          <div class="revenue-item">
            <div class="revenue-label">
              <span class="revenue-icon">🤝</span>
              <span>Ambassador Sales</span>
            </div>
            <div class="revenue-bar">
              <div class="revenue-fill" style="width: 6.3%; background: #f59e0b;"></div>
            </div>
            <div class="revenue-amount">$2,878</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Failed Payments & Issues -->
    <div class="issues-section">
      <h3>Payment Issues & Failed Payments</h3>
      <div class="issues-grid">
        <div class="issue-card">
          <div class="issue-stats">
            <div class="issue-count">47</div>
            <div class="issue-label">Total Failed</div>
          </div>
          <div class="issue-details">
            <div class="issue-item">
              <span>Card Declined</span>
              <span>23</span>
            </div>
            <div class="issue-item">
              <span>Insufficient Funds</span>
              <span>12</span>
            </div>
            <div class="issue-item">
              <span>Expired Cards</span>
              <span>8</span>
            </div>
            <div class="issue-item">
              <span>Other Issues</span>
              <span>4</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { exportToCSV, prepareSubscriptionsRevenueData } from '../../../utils/export.js'

export default {
  name: 'SubscriptionsRevenue',
  data() {
    return {
      selectedPeriod: 'Month',
      timePeriods: ['Week', 'Month', 'Quarter'],
      revenueData: {
        Week: [12500, 13200, 11800, 14500, 15600, 14200, 13800],
        Month: [42000, 45678, 43200, 47800, 51200, 48900, 52300, 50100, 47800, 45678, 43200, 47800],
        Quarter: [125000, 138000, 145000, 152000]
      }
    }
  },
  methods: {
    getRevenueData() {
      const data = this.revenueData[this.selectedPeriod]
      const maxValue = Math.max(...data)
      return data.map(value => (value / maxValue) * 100)
    },
    getRevenueLabels() {
      const labels = {
        Week: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        Month: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        Quarter: ['Q1', 'Q2', 'Q3', 'Q4']
      }
      return labels[this.selectedPeriod]
    },
    getRevenueValue(index) {
      const data = this.revenueData[this.selectedPeriod]
      return '$' + (data[index] / 1000).toFixed(1) + 'k'
    },
    exportToCSV() {
      const data = prepareSubscriptionsRevenueData()
      exportToCSV(data, 'subscriptions-revenue.csv')
    }
  }
}
</script>
