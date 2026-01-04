<template>
  <div class="px-4 py-6 sm:px-0">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900">Dashboard</h2>
    </div>

    <div v-if="loading" class="text-center py-12">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
    </div>

    <div v-else>
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="text-2xl font-bold text-indigo-600">{{ stats.open_leads_count || 0 }}</div>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Open Leads</dt>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="text-2xl font-bold text-green-600">{{ stats.conversion_rate || 0 }}%</div>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Conversion Rate</dt>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="text-2xl font-bold text-blue-600">{{ stats.weekly_goals?.closed || 0 }}</div>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Weekly Closed</dt>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="text-2xl font-bold text-purple-600">{{ stats.weekly_goals?.progress || 0 }}%</div>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Weekly Progress</dt>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Upcoming Reminders -->
      <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
          <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Upcoming Reminders</h3>
          <div v-if="stats.upcoming_reminders && stats.upcoming_reminders.length > 0" class="space-y-3">
            <div
              v-for="reminder in stats.upcoming_reminders"
              :key="reminder.id"
              class="flex items-center justify-between p-3 bg-gray-50 rounded hover:bg-gray-100 transition-colors"
            >
              <div class="flex-1">
                <p class="text-sm font-medium text-gray-900">{{ reminder.message || 'No message' }}</p>
                <p class="text-xs text-gray-500 mt-1">
                  {{ reminder.lead?.first_name || '' }} {{ reminder.lead?.last_name || '' }}
                </p>
              </div>
              <span class="text-xs text-gray-500 ml-4">{{ formatDate(reminder.remind_at) }}</span>
            </div>
          </div>
          <p v-else class="text-sm text-gray-500 text-center py-4">No upcoming reminders</p>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
          <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Recent Activity</h3>
          <div v-if="stats.recent_activity && stats.recent_activity.length > 0" class="space-y-3">
            <div
              v-for="activity in stats.recent_activity"
              :key="activity.id"
              class="flex items-center justify-between p-3 bg-gray-50 rounded hover:bg-gray-100 transition-colors"
            >
              <div class="flex-1">
                <p class="text-sm font-medium text-gray-900">{{ activity.action || 'Unknown action' }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ formatDate(activity.created_at) }}</p>
              </div>
            </div>
          </div>
          <p v-else class="text-sm text-gray-500 text-center py-4">No recent activity</p>
        </div>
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
const stats = ref({})

async function fetchDashboard() {
  try {
    loading.value = true
    let endpoint = '/dashboard/sales-rep'
    
    if (authStore.isSuperAdmin) {
      endpoint = '/dashboard/admin'
    } else if (authStore.isSalesManager) {
      endpoint = '/dashboard/sales-manager'
    }
    
    const response = await api.get(endpoint)
    stats.value = response.data || {}
  } catch (error) {
    console.error('Error fetching dashboard:', error)
    stats.value = {}
  } finally {
    loading.value = false
  }
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString()
}

onMounted(() => {
  fetchDashboard()
})
</script>

