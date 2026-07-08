export function exportToCSV(data, filename = 'export.csv') {
  if (!data || (Array.isArray(data) && data.length === 0)) {
    console.warn('No data to export')
    return
  }

  let csvContent = ''
  
  if (Array.isArray(data)) {
    if (data.length === 0) return
    
    const headers = Object.keys(data[0])
    csvContent = headers.join(',') + '\n'
    
    data.forEach(row => {
      const values = headers.map(header => {
        const value = row[header]
        if (value === null || value === undefined) return ''
        if (typeof value === 'object') return JSON.stringify(value)
        return `"${String(value).replace(/"/g, '""')}"`
      })
      csvContent += values.join(',') + '\n'
    })
  } else if (typeof data === 'object') {
    const rows = flattenObject(data)
    csvContent = 'Key,Value\n'
    rows.forEach(row => {
      csvContent += `"${row.key.replace(/"/g, '""')}","${String(row.value).replace(/"/g, '""')}"\n`
    })
  }

  downloadCSV(csvContent, filename)
}

export function exportTableToCSV(headers, rows, filename = 'export.csv') {
  if (!headers || headers.length === 0) {
    console.warn('No headers provided')
    return
  }

  let csvContent = headers.map(h => `"${String(h).replace(/"/g, '""')}"`).join(',') + '\n'
  
  if (rows && rows.length > 0) {
    rows.forEach(row => {
      const values = headers.map((header, index) => {
        const value = row[index] !== undefined ? row[index] : row[header]
        if (value === null || value === undefined) return ''
        if (typeof value === 'object') return JSON.stringify(value)
        return `"${String(value).replace(/"/g, '""')}"`
      })
      csvContent += values.join(',') + '\n'
    })
  }

  downloadCSV(csvContent, filename)
}

function flattenObject(obj, prefix = '', result = []) {
  for (const key in obj) {
    if (obj.hasOwnProperty(key)) {
      const newKey = prefix ? `${prefix}.${key}` : key
      const value = obj[key]
      
      if (value === null || value === undefined) {
        result.push({ key: newKey, value: '' })
      } else if (typeof value === 'object' && !Array.isArray(value)) {
        flattenObject(value, newKey, result)
      } else if (Array.isArray(value)) {
        if (value.length === 0) {
          result.push({ key: newKey, value: '[]' })
        } else if (typeof value[0] === 'object') {
          value.forEach((item, index) => {
            flattenObject(item, `${newKey}[${index}]`, result)
          })
        } else {
          result.push({ key: newKey, value: value.join('; ') })
        }
      } else {
        result.push({ key: newKey, value })
      }
    }
  }
  return result
}

function downloadCSV(csvContent, filename) {
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const link = document.createElement('a')
  const url = URL.createObjectURL(blob)
  
  link.setAttribute('href', url)
  link.setAttribute('download', filename)
  link.style.visibility = 'hidden'
  
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  
  URL.revokeObjectURL(url)
}

export function prepareSystemHealthData(storageUsage, usedStorage, usedStorageUnit, totalStorage, errorRate, criticalErrors, warningErrors, infoErrors, recentErrors) {
  const data = [
    { Metric: 'Storage Usage', Value: `${Number(storageUsage).toFixed(4)}%` },
    { Metric: 'Used Storage', Value: `${usedStorage} ${usedStorageUnit}` },
    { Metric: 'Total Storage', Value: totalStorage },
    { Metric: 'Error Rate', Value: `${errorRate}%` },
    { Metric: 'Critical Errors', Value: criticalErrors },
    { Metric: 'Warning Errors', Value: warningErrors },
    { Metric: 'Info Errors', Value: infoErrors }
  ]

  if (recentErrors && recentErrors.length > 0) {
    data.push({ Metric: '', Value: '' })
    data.push({ Metric: 'Recent Errors', Value: '' })
    recentErrors.forEach((error, index) => {
      data.push({
        Metric: `Error #${index + 1}`,
        Value: `${error.type} - ${error.message} (${error.severity}) - ${error.time}${error.userId ? ` - User: ${error.userId}` : ''}${error.file ? ` - File: ${error.file}` : ''}`
      })
    })
  }

  return data
}

export function prepareUserGrowthData(analyticsData) {
  const data = []
  
  data.push({ Category: 'Metrics', Metric: 'Total Signups', Value: analyticsData.metrics?.total_signups || 0 })
  data.push({ Category: 'Metrics', Metric: 'Daily Active Users', Value: analyticsData.metrics?.daily_active_users || 0 })
  data.push({ Category: 'Metrics', Metric: 'Monthly Active Users', Value: analyticsData.metrics?.monthly_active_users || 0 })
  data.push({ Category: 'Metrics', Metric: 'Avg Session Time', Value: analyticsData.metrics?.avg_session_time || '0m 0s' })
  
  data.push({ Category: '', Metric: '', Value: '' })
  data.push({ Category: 'Retention Analysis', Metric: '', Value: '' })
  data.push({ Category: 'Retention Analysis', Metric: 'New Users', Value: `${analyticsData.retention_analysis?.new_vs_returning?.new_users || 0} (${analyticsData.retention_analysis?.new_vs_returning?.new_users_percentage || 0}%)` })
  data.push({ Category: 'Retention Analysis', Metric: 'Returning Users', Value: `${analyticsData.retention_analysis?.new_vs_returning?.returning_users || 0} (${analyticsData.retention_analysis?.new_vs_returning?.returning_users_percentage || 0}%)` })
  data.push({ Category: 'Retention Analysis', Metric: '1 Week Retention', Value: `${analyticsData.retention_analysis?.retention_rates?.one_week_retention || 0}%` })
  data.push({ Category: 'Retention Analysis', Metric: '1 Month Retention', Value: `${analyticsData.retention_analysis?.retention_rates?.one_month_retention || 0}%` })
  
  if (analyticsData.dropoff_funnel && analyticsData.dropoff_funnel.length > 0) {
    data.push({ Category: '', Metric: '', Value: '' })
    data.push({ Category: 'Drop-off Funnel', Metric: '', Value: '' })
    analyticsData.dropoff_funnel.forEach((step) => {
      data.push({
        Category: 'Drop-off Funnel',
        Metric: `${step.step} - ${step.title}`,
        Value: `${step.users} users - ${step.percentage}%`
      })
    })
  }

  return data
}

export function prepareDemographicsData(countries, cities) {
  const data = []
  
  if (countries && countries.length > 0) {
    data.push({ Type: 'Country', Name: '', Count: '', Percentage: '' })
    countries.forEach(country => {
      data.push({
        Type: 'Country',
        Name: country.name,
        Count: country.count,
        Percentage: country.percentage ? `${country.percentage}%` : ''
      })
    })
  }
  
  if (cities && cities.length > 0) {
    data.push({ Type: '', Name: '', Count: '', Percentage: '' })
    data.push({ Type: 'City', Name: '', Count: '', Percentage: '' })
    cities.forEach(city => {
      data.push({
        Type: 'City',
        Name: `${city.city}, ${city.country}`,
        Count: city.count,
        Percentage: `${city.percentage}%`
      })
    })
  }

  return data
}

export function prepareInterviewPrepData(data) {
  const exportData = [
    { Metric: 'Feature Users', Value: data.feature_users || 0 },
    { Metric: 'Avg Questions Generated', Value: data.avg_questions_generated || 0 },
    { Metric: 'Mock Interviews Completed', Value: data.mock_interviews_completed || 0 },
    { Metric: 'Avg Feedback Score', Value: data.avg_feedback_score || '0/5' },
    { Metric: '', Value: '' },
    { Metric: 'Users Who Attempted', Value: data.attempts?.users_who_attempted || 0 },
    { Metric: 'First Attempt Success', Value: data.attempts?.first_attempt_success || 0 },
    { Metric: 'Required Retry', Value: data.attempts?.required_retry || 0 }
  ]
  
  return exportData
}

export function prepareCvJobProcessingData(analyticsData) {
  const data = []
  
  data.push({ Metric: 'Daily CV Uploads (Avg)', Value: analyticsData.daily_cv_uploads?.average_daily || 0 })
  data.push({ Metric: 'Job Links Processed', Value: analyticsData.job_link_processing || 0 })
  data.push({ Metric: 'Conversion Rate', Value: `${analyticsData.conversion_rate || 0}%` })
  data.push({ Metric: 'Applications Generated', Value: analyticsData.applications_generated || 0 })
  
  if (analyticsData.busiest_times && Object.keys(analyticsData.busiest_times).length > 0) {
    data.push({ Metric: '', Value: '' })
    data.push({ Metric: 'Busiest Upload Times', Value: '' })
    Object.entries(analyticsData.busiest_times).forEach(([time, count]) => {
      data.push({ Metric: time, Value: count })
    })
  }
  
  if (analyticsData.sector_stats && analyticsData.sector_stats.length > 0) {
    data.push({ Metric: '', Value: '' })
    data.push({ Metric: 'Popular Job Sectors', Value: '' })
    analyticsData.sector_stats.forEach(sector => {
      data.push({
        Metric: sector.name,
        Value: `${sector.applications} applications - ${sector.percentage}%`
      })
    })
  }

  if (analyticsData.country_stats && analyticsData.country_stats.length > 0) {
    data.push({ Metric: '', Value: '' })
    data.push({ Metric: 'Country-wise Statistics', Value: '' })
    analyticsData.country_stats.forEach(country => {
      data.push({ Metric: '', Value: '' })
      data.push({ Metric: `Country: ${country.country}`, Value: '' })
      data.push({ 
        Metric: 'CV Uploads', 
        Value: `Total: ${country.cv_uploads.total} (${country.cv_uploads.percentage}%)` 
      })
      data.push({ 
        Metric: 'Job Link Processing', 
        Value: `Total: ${country.job_link_processing.total} (${country.job_link_processing.percentage}%)` 
      })
      data.push({ 
        Metric: 'Application Submission', 
        Value: `Total: ${country.application_submission.total} (${country.application_submission.percentage}%)` 
      })
    })
  }

  return data
}

export function prepareMarketingReferralsData(topPartners, pendingPayments, promoCodeUsage, promoCodes) {
  const data = []
  
  const allKeys = ['Type', 'Name', 'Partner Type', 'PromoCode', 'Signups', 'Revenue', 'Commission', 'Status', 'Total Usage', 'Daily Average', 'Weekly Average', 'Monthly Average', 'Last Used']
  
  if (topPartners && topPartners.length > 0) {
    data.push({ Type: 'Top Partners', Name: '', 'Partner Type': '', PromoCode: '', Signups: '', Revenue: '', Commission: '', Status: '', 'Total Usage': '', 'Daily Average': '', 'Weekly Average': '', 'Monthly Average': '', 'Last Used': '' })
    topPartners.forEach(partner => {
      const row = {}
      allKeys.forEach(key => {
        if (key === 'Name') row[key] = partner.name
        else if (key === 'Partner Type') row[key] = partner.type
        else if (key === 'PromoCode') row[key] = partner.promoCode
        else if (key === 'Signups') row[key] = partner.signups
        else if (key === 'Revenue') row[key] = partner.revenue || ''
        else if (key === 'Commission') row[key] = partner.commission || ''
        else if (key === 'Type') row[key] = 'Top Partners'
        else row[key] = ''
      })
      data.push(row)
    })
  }
  
  if (pendingPayments && pendingPayments.length > 0) {
    data.push({ Type: '', Name: '', 'Partner Type': '', PromoCode: '', Signups: '', Revenue: '', Commission: '', Status: '', 'Total Usage': '', 'Daily Average': '', 'Weekly Average': '', 'Monthly Average': '', 'Last Used': '' })
    data.push({ Type: 'Pending Payments', Name: '', 'Partner Type': '', PromoCode: '', Signups: '', Revenue: '', Commission: '', Status: '', 'Total Usage': '', 'Daily Average': '', 'Weekly Average': '', 'Monthly Average': '', 'Last Used': '' })
    pendingPayments.forEach(payment => {
      const row = {}
      allKeys.forEach(key => {
        if (key === 'Name') row[key] = payment.partner
        else if (key === 'Commission') row[key] = payment.amount
        else if (key === 'Status') row[key] = payment.status
        else if (key === 'Type') row[key] = 'Pending Payments'
        else row[key] = ''
      })
      data.push(row)
    })
  }
  
  if (promoCodeUsage && promoCodeUsage.length > 0) {
    data.push({ Type: '', Name: '', 'Partner Type': '', PromoCode: '', Signups: '', Revenue: '', Commission: '', Status: '', 'Total Usage': '', 'Daily Average': '', 'Weekly Average': '', 'Monthly Average': '', 'Last Used': '' })
    data.push({ Type: 'Promo Code Usage', Name: '', 'Partner Type': '', PromoCode: '', Signups: '', Revenue: '', Commission: '', Status: '', 'Total Usage': '', 'Daily Average': '', 'Weekly Average': '', 'Monthly Average': '', 'Last Used': '' })
    promoCodeUsage.forEach(usage => {
      const row = {}
      allKeys.forEach(key => {
        if (key === 'Name') row[key] = usage.partner
        else if (key === 'PromoCode') row[key] = usage.code
        else if (key === 'Total Usage') row[key] = usage.totalUsage
        else if (key === 'Daily Average') row[key] = usage.dailyAverage
        else if (key === 'Weekly Average') row[key] = usage.weeklyAverage
        else if (key === 'Monthly Average') row[key] = usage.monthlyAverage
        else if (key === 'Last Used') row[key] = usage.lastUsed
        else if (key === 'Type') row[key] = 'Promo Code Usage'
        else row[key] = ''
      })
      data.push(row)
    })
  }
  
  if (promoCodes && promoCodes.length > 0) {
    data.push({ Type: '', Name: '', 'Partner Type': '', PromoCode: '', Signups: '', Revenue: '', Commission: '', Status: '', 'Total Usage': '', 'Daily Average': '', 'Weekly Average': '', 'Monthly Average': '', 'Last Used': '' })
    data.push({ Type: 'Detailed Promo Codes', Name: '', 'Partner Type': '', PromoCode: '', Signups: '', Revenue: '', Commission: '', Status: '', 'Total Usage': '', 'Daily Average': '', 'Weekly Average': '', 'Monthly Average': '', 'Last Used': '' })
    promoCodes.forEach(code => {
      const row = {}
      allKeys.forEach(key => {
        if (key === 'Name') row[key] = code.partner
        else if (key === 'PromoCode') row[key] = code.code
        else if (key === 'Signups') row[key] = code.signups
        else if (key === 'Revenue') row[key] = code.revenue
        else if (key === 'Commission') row[key] = code.commission || ''
        else if (key === 'Status') row[key] = code.status
        else if (key === 'Type') row[key] = 'Detailed Promo Codes'
        else row[key] = ''
      })
      data.push(row)
    })
  }

  return data
}

export function prepareSubscriptionsRevenueData() {
  const data = [
    { Metric: 'Active Subscribers', Value: '3,247' },
    { Metric: 'Average Revenue Per User', Value: '$14.07' },
    { Metric: 'Upgrade Conversion Rate', Value: '23%' },
    { Metric: '', Value: '' },
    { Metric: 'Plan Distribution', Value: '' },
    { Metric: 'Free Plan Users', Value: '8,456 (72.3%)' },
    { Metric: 'Pro Plan Users', Value: '2,189 (18.7%)' },
    { Metric: 'Premium Plan Users', Value: '1,058 (9.0%)' },
    { Metric: '', Value: '' },
    { Metric: 'Revenue Sources', Value: '' },
    { Metric: 'Subscriptions', Value: '$35,857' },
    { Metric: 'Discount Codes', Value: '$6,943' },
    { Metric: 'Ambassador Sales', Value: '$2,878' },
    { Metric: '', Value: '' },
    { Metric: 'Payment Issues', Value: '' },
    { Metric: 'Total Failed Payments', Value: '47' },
    { Metric: 'Card Declined', Value: '23' },
    { Metric: 'Insufficient Funds', Value: '12' },
    { Metric: 'Expired Cards', Value: '8' },
    { Metric: 'Other Issues', Value: '4' }
  ]
  
  return data
}

