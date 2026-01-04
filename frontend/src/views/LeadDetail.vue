<template>
  <div class="px-4 py-6 sm:px-0">
    <div v-if="loading" class="text-center py-12">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
    </div>

    <div v-else-if="lead">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h2 class="text-2xl font-bold text-gray-900">{{ lead.full_name }}</h2>
          <p class="text-sm text-gray-500">{{ lead.company }}</p>
        </div>
        <button
          @click="$router.back()"
          class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded text-sm"
        >
          Back
        </button>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Lead Info -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-medium mb-4">Lead Information</h3>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="text-sm font-medium text-gray-500">Email</label>
                <p class="mt-1 text-sm text-gray-900">{{ lead.email || 'N/A' }}</p>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-500">Phone</label>
                <p class="mt-1 text-sm text-gray-900">{{ lead.phone || 'N/A' }}</p>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-500">Source</label>
                <p class="mt-1 text-sm text-gray-900">{{ lead.source || 'N/A' }}</p>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-500">Stage</label>
                <span :class="getStageColor(lead.stage)" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full">
                  {{ lead.stage }}
                </span>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-500">Value</label>
                <p class="mt-1 text-sm text-gray-900">${{ lead.value?.toLocaleString() || '0' }}</p>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-500">Probability</label>
                <p class="mt-1 text-sm text-gray-900">{{ lead.probability }}%</p>
              </div>
            </div>
            <div class="mt-4">
              <label class="text-sm font-medium text-gray-500">Notes</label>
              <p class="mt-1 text-sm text-gray-900">{{ lead.notes || 'No notes' }}</p>
            </div>
          </div>

          <!-- Activities -->
          <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-medium mb-4">Activities</h3>
            <div v-if="activities.length" class="space-y-4">
              <div
                v-for="activity in activities"
                :key="activity.id"
                class="border-l-4 border-indigo-500 pl-4 py-2"
              >
                <p class="text-sm text-gray-900">{{ activity.description }}</p>
                <p class="text-xs text-gray-500 mt-1">
                  {{ activity.user?.name || 'System' }} • {{ formatDate(activity.created_at) }}
                </p>
              </div>
            </div>
            <p v-else class="text-sm text-gray-500">No activities yet</p>
            <form @submit.prevent="addActivity" class="mt-4">
              <div class="flex gap-2">
                <input
                  v-model="activityForm.description"
                  type="text"
                  placeholder="Add activity note..."
                  class="flex-1 border border-gray-300 rounded px-3 py-2 text-sm"
                  required
                />
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded text-sm">
                  Add
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-medium mb-4">Quick Actions</h3>
            <div class="space-y-3">
              <div>
                <label class="block text-xs text-gray-500 mb-1">Stage</label>
                <select
                  v-model="lead.stage"
                  @change="updateStage"
                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  <option value="new">New</option>
                  <option value="contacted">Contacted</option>
                  <option value="qualified">Qualified</option>
                  <option value="proposal">Proposal</option>
                  <option value="negotiation">Negotiation</option>
                  <option value="closed_won">Closed Won</option>
                  <option value="closed_lost">Closed Lost</option>
                </select>
              </div>
              <div>
                <label class="block text-xs text-gray-500 mb-1">Value ($)</label>
                <input
                  v-model.number="lead.value"
                  type="number"
                  step="0.01"
                  placeholder="0.00"
                  @blur="updateLead"
                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-xs text-gray-500 mb-1">Probability (%)</label>
                <input
                  v-model.number="lead.probability"
                  type="number"
                  min="0"
                  max="100"
                  placeholder="0"
                  @blur="updateLead"
                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
            </div>
          </div>

          <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-medium mb-4">Reminders</h3>
            <div v-if="reminders.length" class="space-y-2">
              <div
                v-for="reminder in reminders"
                :key="reminder.id"
                class="p-2 bg-gray-50 rounded text-sm"
              >
                <p>{{ reminder.message }}</p>
                <p class="text-xs text-gray-500">{{ formatDate(reminder.remind_at) }}</p>
              </div>
            </div>
            <p v-else class="text-sm text-gray-500">No reminders</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../services/api'

const route = useRoute()
const loading = ref(true)
const lead = ref(null)
const activities = ref([])
const reminders = ref([])

const activityForm = ref({
  description: '',
  type: 'note',
})

async function fetchLead() {
  try {
    loading.value = true
    const response = await api.get(`/leads/${route.params.id}`)
    lead.value = response.data
    // Fetch activities separately if not included
    if (!response.data.activities) {
      const activitiesRes = await api.get(`/leads/${route.params.id}/activities`)
      activities.value = activitiesRes.data || []
    } else {
      activities.value = response.data.activities || []
    }
    reminders.value = response.data.reminders || []
  } catch (error) {
    console.error('Error fetching lead:', error)
    alert('Failed to load lead details. Please try again.')
  } finally {
    loading.value = false
  }
}

async function updateStage() {
  try {
    await api.put(`/leads/${lead.value.id}`, { stage: lead.value.stage })
    await fetchLead()
  } catch (error) {
    console.error('Error updating stage:', error)
  }
}

async function updateLead() {
  try {
    await api.put(`/leads/${lead.value.id}`, {
      value: lead.value.value,
      probability: lead.value.probability,
    })
  } catch (error) {
    console.error('Error updating lead:', error)
  }
}

async function addActivity() {
  if (!activityForm.value.description.trim()) {
    return
  }
  try {
    await api.post(`/leads/${lead.value.id}/activities`, activityForm.value)
    activityForm.value.description = ''
    await fetchLead()
  } catch (error) {
    console.error('Error adding activity:', error)
    alert(error.response?.data?.message || 'Failed to add activity. Please try again.')
  }
}

function getStageColor(stage) {
  const colors = {
    new: 'bg-blue-100 text-blue-800',
    contacted: 'bg-yellow-100 text-yellow-800',
    qualified: 'bg-green-100 text-green-800',
    proposal: 'bg-purple-100 text-purple-800',
    negotiation: 'bg-orange-100 text-orange-800',
    closed_won: 'bg-green-100 text-green-800',
    closed_lost: 'bg-red-100 text-red-800',
  }
  return colors[stage] || 'bg-gray-100 text-gray-800'
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString()
}

onMounted(() => {
  fetchLead()
})
</script>

