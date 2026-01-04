<template>
  <div class="px-4 py-6 sm:px-0">
    <h2 class="text-2xl font-bold text-gray-900 mb-6">Analytics</h2>

    <div v-if="loading" class="text-center py-12">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
    </div>

    <div v-else class="space-y-6">
      <!-- Funnel Metrics -->
      <div class="bg-white shadow rounded-lg p-6">
        <h3 class="text-lg font-medium mb-4">Sales Funnel</h3>
        <div v-if="Object.keys(funnelMetrics).length === 0" class="text-center py-8 text-sm text-gray-500">
          No funnel data available
        </div>
        <div v-else class="space-y-4">
          <div
            v-for="(metric, stage) in funnelMetrics"
            :key="stage"
            class="flex items-center justify-between p-4 bg-gray-50 rounded"
          >
            <div class="flex-1">
              <div class="flex justify-between mb-2">
                <span class="font-medium capitalize">{{ stage.replace(/_/g, ' ') }}</span>
                <span class="text-sm text-gray-600">{{ metric.count || 0 }} leads</span>
              </div>
              <div class="w-full bg-gray-200 rounded-full h-2">
                <div
                  class="bg-indigo-600 h-2 rounded-full transition-all"
                  :style="{ width: Math.min((metric.conversion_rate || 0), 100) + '%' }"
                ></div>
              </div>
              <p class="text-xs text-gray-500 mt-1">Conversion: {{ (metric.conversion_rate || 0).toFixed(2) }}%</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Source Performance -->
      <div class="bg-white shadow rounded-lg p-6">
        <h3 class="text-lg font-medium mb-4">Source Performance</h3>
        <div v-if="sourcePerformance.length === 0" class="text-center py-8 text-sm text-gray-500">
          No source data available
        </div>
        <table v-else class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Source</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Won</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Conversion Rate</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="source in sourcePerformance" :key="source.source">
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ source.source || 'N/A' }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ source.total || 0 }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ source.won || 0 }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ source.conversion_rate || 0 }}%</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Team Performance (for managers) -->
      <div v-if="teamPerformance.length" class="bg-white shadow rounded-lg p-6">
        <h3 class="text-lg font-medium mb-4">Team Performance</h3>
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Leads</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Won</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Open</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Conversion Rate</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pipeline Value</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="member in teamPerformance" :key="member.user_id">
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ member.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ member.total_leads }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ member.won }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ member.open }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ member.conversion_rate }}%</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${{ member.pipeline_value?.toLocaleString() }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'

const authStore = useAuthStore()
const loading = ref(true)
const funnelMetrics = ref({})
const sourcePerformance = ref([])
const teamPerformance = ref([])

async function fetchAnalytics() {
  try {
    loading.value = true

    const [funnelRes, sourceRes, teamRes] = await Promise.all([
      api.get('/analytics/funnel'),
      api.get('/analytics/source-performance'),
      authStore.isSalesManager || authStore.isSuperAdmin
        ? api.get('/analytics/team-performance')
        : Promise.resolve({ data: [] }),
    ])

    funnelMetrics.value = funnelRes.data
    sourcePerformance.value = sourceRes.data
    teamPerformance.value = teamRes.data || []
  } catch (error) {
    console.error('Error fetching analytics:', error)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchAnalytics()
})
</script>

