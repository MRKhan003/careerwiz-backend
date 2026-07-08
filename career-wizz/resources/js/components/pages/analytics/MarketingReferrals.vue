<template>
  <div class="analytics-container">
    <div class="export-header">
      <button @click="exportToCSV" class="export-btn">Export CSV</button>
    </div>

    <!-- Top Performing Partners -->
    <div class="analytics-section">
      <h2>Top Performing Partners</h2>
      <div class="partners-grid">
        <div class="partner-card" v-for="partner in topPartners" :key="partner.id">
          <div class="partner-header">
            <div class="partner-info">
              <h4>{{ partner.name }}</h4>
              <span class="partner-type">{{ partner.type }}</span>
            </div>
            <div class="partner-rank">#{{ partner.rank }}</div>
          </div>
          <div class="partner-stats">
            <div class="stat-row">
              <span>Promo Code</span>
              <span class="promo-code">{{ partner.promoCode }}</span>
            </div>
            <div class="stat-row">
              <span>Sign-ups</span>
              <span class="stat-value">{{ partner.signups }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Commission Tracking -->
    <div class="analytics-section">
      <h2>Commission Tracking</h2>
      <div class="commission-grid">
        <div class="commission-card">
          <div class="commission-header">
            <span class="commission-icon">💳</span>
            <h4>Pending Payments</h4>
          </div>
          <div class="commission-stats">
            <div class="commission-amount">$8,234</div>
            <div class="commission-count">23 Partners</div>
          </div>
          <div class="commission-list">
            <div class="commission-item" v-for="payment in pendingPayments" :key="payment.id">
              <div class="payment-info">
                <span class="partner-name">{{ payment.partner }}</span>
                <span class="payment-amount">${{ payment.amount.toLocaleString() }}</span>
              </div>
              <span class="payment-status">{{ payment.status }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Promo Code Usage Frequency -->
    <div class="analytics-section">
      <h2>Promo Code Usage Frequency</h2>
      <div class="usage-table">
        <div class="table-header">
          <div class="header-cell">Promo Code</div>
          <div class="header-cell">Partner</div>
          <div class="header-cell">Total Usage</div>
          <div class="header-cell">Daily Average</div>
          <div class="header-cell">Weekly Average</div>
          <div class="header-cell">Monthly Average</div>
          <div class="header-cell">Last Used</div>
        </div>
        <div class="table-row" v-for="usage in promoCodeUsage" :key="usage.id">
          <div class="table-cell">
            <span class="code-text">{{ usage.code }}</span>
          </div>
          <div class="table-cell">
            <span class="partner-name">{{ usage.partner }}</span>
          </div>
          <div class="table-cell">
            <span class="usage-count">{{ usage.totalUsage }}</span>
          </div>
          <div class="table-cell">
            <span class="daily-avg">{{ usage.dailyAverage }}</span>
          </div>
          <div class="table-cell">
            <span class="weekly-avg">{{ usage.weeklyAverage }}</span>
          </div>
          <div class="table-cell">
            <span class="monthly-avg">{{ usage.monthlyAverage }}</span>
          </div>
          <div class="table-cell">
            <span class="last-used">{{ usage.lastUsed }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Detailed Promo Code Analytics -->
    <div class="analytics-section">
      <h2>Detailed Promo Code Analytics</h2>
      <div class="promo-table">
        <div class="table-header">
          <div class="header-cell">Promo Code</div>
          <div class="header-cell">Partner</div>
          <div class="header-cell">Sign-ups</div>
          <div class="header-cell">Plans Chosen</div>
          <div class="header-cell">Top Regions</div>
          <div class="header-cell">Revenue</div>
          <div class="header-cell">Status</div>
        </div>
        <div class="table-row" v-for="code in promoCodes" :key="code.id">
          <div class="table-cell">
            <span class="code-text">{{ code.code }}</span>
          </div>
          <div class="table-cell">
            <span class="partner-name">{{ code.partner }}</span>
          </div>
          <div class="table-cell">
            <span class="signup-count">{{ code.signups }}</span>
          </div>
          <div class="table-cell">
            <div class="plans-breakdown">
              <div class="plan-item" v-for="plan in code.plans" :key="plan.name">
                <span class="plan-icon">{{ plan.icon }}</span>
                <span class="plan-name">{{ plan.name }}</span>
                <span class="plan-count">{{ plan.count }}</span>
              </div>
            </div>
          </div>
          <div class="table-cell">
            <div class="regions-breakdown">
              <div class="region-item" v-for="region in code.regions" :key="region.name">
                <span class="region-name">{{ region.name }}</span>
                <span class="region-count">{{ region.count }}</span>
              </div>
            </div>
          </div>
          <div class="table-cell">
            <span class="revenue-amount">${{ code.revenue.toLocaleString() }}</span>
          </div>
          <div class="table-cell">
            <span :class="['status-badge', code.status]">{{ code.status }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { exportToCSV, prepareMarketingReferralsData } from '../../../utils/export.js'

export default {
  name: 'MarketingReferrals',
  data() {
    return {
      selectedPeriod: 'Month',
      timePeriods: ['Week', 'Month', 'Quarter'],
      promoData: {
        Week: [45, 67, 89, 34, 56, 78, 92],
        Month: [156, 234, 189, 267, 198, 145, 178, 223, 189, 234, 267, 198],
        Quarter: [456, 567, 678, 789]
      },
      topPartners: [
        {
          id: 1,
          name: 'Sarah Johnson',
          type: 'Influencer',
          avatar: '👩‍💼',
          rank: 1,
          promoCode: 'SARAH20',
          signups: 234,
          revenue: 15600,
          commission: 3120,
          conversionRate: 23.4
        },
        {
          id: 2,
          name: 'TechGuru Mike',
          type: 'YouTuber',
          avatar: '👨‍💻',
          rank: 2,
          promoCode: 'MIKE15',
          signups: 189,
          revenue: 12340,
          commission: 2468,
          conversionRate: 19.8
        },
        {
          id: 3,
          name: 'CareerCoach Lisa',
          type: 'Podcaster',
          avatar: '👩‍🎓',
          rank: 3,
          promoCode: 'LISA25',
          signups: 156,
          revenue: 9870,
          commission: 1974,
          conversionRate: 18.2
        }
      ],
      topRegions: [
        { name: 'United States', flag: '🇺🇸', count: 1247, revenue: 23450, percentage: 43.8 },
        { name: 'United Kingdom', flag: '🇬🇧', count: 567, revenue: 9870, percentage: 19.9 },
        { name: 'Canada', flag: '🇨🇦', count: 345, revenue: 6230, percentage: 12.1 },
        { name: 'Australia', flag: '🇦🇺', count: 234, revenue: 4230, percentage: 8.2 },
        { name: 'Germany', flag: '🇩🇪', count: 189, revenue: 3450, percentage: 6.6 }
      ],
      subscriptionPlans: [
        { name: 'Free Plan', icon: '🆓', users: 1890, percentage: 66.4, revenue: 0, color: '#e2e8f0' },
        { name: 'Pro Plan', icon: '⭐', users: 567, percentage: 19.9, revenue: 28350, color: '#3b82f6' },
        { name: 'Premium Plan', icon: '👑', users: 390, percentage: 13.7, revenue: 17328, color: '#f59e0b' }
      ],
      pendingPayments: [
        { id: 1, partner: 'Sarah Johnson', amount: 3120, status: 'Pending' },
        { id: 2, partner: 'TechGuru Mike', amount: 2468, status: 'Processing' },
        { id: 3, partner: 'CareerCoach Lisa', amount: 1974, status: 'Pending' },
        { id: 4, partner: 'JobHunt Pro', amount: 672, status: 'Processing' }
      ],
      promoCodes: [
        { 
          id: 1, 
          code: 'SARAH20', 
          partner: 'Sarah Johnson', 
          signups: 234, 
          revenue: 15600, 
          commission: 3120, 
          status: 'Active',
          plans: [
            { name: 'Free', icon: '🆓', count: 156 },
            { name: 'Pro', icon: '⭐', count: 45 },
            { name: 'Premium', icon: '👑', count: 33 }
          ],
          regions: [
            { name: 'United States', flag: '🇺🇸', count: 89 },
            { name: 'United Kingdom', flag: '🇬🇧', count: 45 },
            { name: 'Canada', flag: '🇨🇦', count: 32 },
            { name: 'Australia', flag: '🇦🇺', count: 28 },
            { name: 'Germany', flag: '🇩🇪', count: 20 }
          ]
        },
        { 
          id: 2, 
          code: 'MIKE15', 
          partner: 'TechGuru Mike', 
          signups: 189, 
          revenue: 12340, 
          commission: 2468, 
          status: 'Active',
          plans: [
            { name: 'Free', icon: '🆓', count: 126 },
            { name: 'Pro', icon: '⭐', count: 38 },
            { name: 'Premium', icon: '👑', count: 25 }
          ],
          regions: [
            { name: 'United States', flag: '🇺🇸', count: 67 },
            { name: 'United Kingdom', flag: '🇬🇧', count: 34 },
            { name: 'Canada', flag: '🇨🇦', count: 28 },
            { name: 'Australia', flag: '🇦🇺', count: 22 },
            { name: 'Germany', flag: '🇩🇪', count: 18 }
          ]
        },
        { 
          id: 3, 
          code: 'LISA25', 
          partner: 'CareerCoach Lisa', 
          signups: 156, 
          revenue: 9870, 
          commission: 1974, 
          status: 'Active',
          plans: [
            { name: 'Free', icon: '🆓', count: 104 },
            { name: 'Pro', icon: '⭐', count: 31 },
            { name: 'Premium', icon: '👑', count: 21 }
          ],
          regions: [
            { name: 'United States', flag: '🇺🇸', count: 52 },
            { name: 'United Kingdom', flag: '🇬🇧', count: 28 },
            { name: 'Canada', flag: '🇨🇦', count: 24 },
            { name: 'Australia', flag: '🇦🇺', count: 18 },
            { name: 'Germany', flag: '🇩🇪', count: 15 }
          ]
        },
        { 
          id: 4, 
          code: 'JOBHUNT10', 
          partner: 'JobHunt Pro', 
          signups: 134, 
          revenue: 6720, 
          commission: 672, 
          status: 'Paused',
          plans: [
            { name: 'Free', icon: '🆓', count: 89 },
            { name: 'Pro', icon: '⭐', count: 28 },
            { name: 'Premium', icon: '👑', count: 17 }
          ],
          regions: [
            { name: 'United States', flag: '🇺🇸', count: 45 },
            { name: 'United Kingdom', flag: '🇬🇧', count: 23 },
            { name: 'Canada', flag: '🇨🇦', count: 19 },
            { name: 'Australia', flag: '🇦🇺', count: 15 },
            { name: 'Germany', flag: '🇩🇪', count: 12 }
          ]
        },
        { 
          id: 5, 
          code: 'CAREER30', 
          partner: 'Career Boost', 
          signups: 98, 
          revenue: 4900, 
          commission: 980, 
          status: 'Active',
          plans: [
            { name: 'Free', icon: '🆓', count: 65 },
            { name: 'Pro', icon: '⭐', count: 20 },
            { name: 'Premium', icon: '👑', count: 13 }
          ],
          regions: [
            { name: 'United States', flag: '🇺🇸', count: 32 },
            { name: 'United Kingdom', flag: '🇬🇧', count: 18 },
            { name: 'Canada', flag: '🇨🇦', count: 15 },
            { name: 'Australia', flag: '🇦🇺', count: 12 },
            { name: 'Germany', flag: '🇩🇪', count: 9 }
          ]
        }
      ],
      promoCodeUsage: [
        { 
          id: 1, 
          code: 'SARAH20', 
          partner: 'Sarah Johnson', 
          totalUsage: 234, 
          dailyAverage: 7.8, 
          weeklyAverage: 54.6, 
          monthlyAverage: 234, 
          lastUsed: '2 hours ago' 
        },
        { 
          id: 2, 
          code: 'MIKE15', 
          partner: 'TechGuru Mike', 
          totalUsage: 189, 
          dailyAverage: 6.3, 
          weeklyAverage: 44.1, 
          monthlyAverage: 189, 
          lastUsed: '1 day ago' 
        },
        { 
          id: 3, 
          code: 'LISA25', 
          partner: 'CareerCoach Lisa', 
          totalUsage: 156, 
          dailyAverage: 5.2, 
          weeklyAverage: 36.4, 
          monthlyAverage: 156, 
          lastUsed: '3 hours ago' 
        },
        { 
          id: 4, 
          code: 'JOBHUNT10', 
          partner: 'JobHunt Pro', 
          totalUsage: 134, 
          dailyAverage: 4.5, 
          weeklyAverage: 31.3, 
          monthlyAverage: 134, 
          lastUsed: '5 days ago' 
        },
        { 
          id: 5, 
          code: 'CAREER30', 
          partner: 'Career Boost', 
          totalUsage: 98, 
          dailyAverage: 3.3, 
          weeklyAverage: 22.9, 
          monthlyAverage: 98, 
          lastUsed: '1 week ago' 
        },
        { 
          id: 6, 
          code: 'TECH50', 
          partner: 'Tech Influencer', 
          totalUsage: 87, 
          dailyAverage: 2.9, 
          weeklyAverage: 20.3, 
          monthlyAverage: 87, 
          lastUsed: '2 days ago' 
        },
        { 
          id: 7, 
          code: 'STARTUP25', 
          partner: 'Startup Mentor', 
          totalUsage: 76, 
          dailyAverage: 2.5, 
          weeklyAverage: 17.7, 
          monthlyAverage: 76, 
          lastUsed: '4 hours ago' 
        },
        { 
          id: 8, 
          code: 'FREELANCE20', 
          partner: 'Freelance Coach', 
          totalUsage: 65, 
          dailyAverage: 2.2, 
          weeklyAverage: 15.2, 
          monthlyAverage: 65, 
          lastUsed: '6 hours ago' 
        }
      ]
    }
  },
  methods: {
    getPromoData() {
      const data = this.promoData[this.selectedPeriod]
      const maxValue = Math.max(...data)
      return data.map(value => (value / maxValue) * 100)
    },
    getPromoLabels() {
      const labels = {
        Week: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        Month: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        Quarter: ['Q1', 'Q2', 'Q3', 'Q4']
      }
      return labels[this.selectedPeriod]
    },
    getPromoValue(index) {
      const data = this.promoData[this.selectedPeriod]
      return data[index]
    },
    exportToCSV() {
      const data = prepareMarketingReferralsData(
        this.topPartners,
        this.pendingPayments,
        this.promoCodeUsage,
        this.promoCodes
      )
      exportToCSV(data, 'marketing-referrals.csv')
    }
  }
}
</script>
