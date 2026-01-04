<template>
  <div class="px-4 py-6 sm:px-0">
    <div class="mb-6 flex justify-between items-center">
      <h2 class="text-2xl font-bold text-gray-900">Leads</h2>
      <div class="flex gap-2">
        <button
          @click="showExportModal = true"
          class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded text-sm"
        >
          Export
        </button>
        <button
          @click="showModal = true"
          class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded text-sm"
        >
          Add Lead
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-lg shadow mb-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <input
          v-model="filters.search"
          type="text"
          placeholder="Search..."
          class="border border-gray-300 rounded px-3 py-2 text-sm"
          @input="fetchLeads"
        />
        <select
          v-model="filters.stage"
          class="border border-gray-300 rounded px-3 py-2 text-sm"
          @change="fetchLeads"
        >
          <option value="">All Stages</option>
          <option value="new">New</option>
          <option value="contacted">Contacted</option>
          <option value="qualified">Qualified</option>
          <option value="proposal">Proposal</option>
          <option value="negotiation">Negotiation</option>
          <option value="closed_won">Closed Won</option>
          <option value="closed_lost">Closed Lost</option>
        </select>
        <select
          v-model="filters.source"
          class="border border-gray-300 rounded px-3 py-2 text-sm"
          @change="fetchLeads"
        >
          <option value="">All Sources</option>
          <option value="website">Website</option>
          <option value="referral">Referral</option>
          <option value="cold_call">Cold Call</option>
          <option value="social_media">Social Media</option>
          <option value="email_campaign">Email Campaign</option>
        </select>
        <button
          @click="resetFilters"
          class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded text-sm"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="bg-white shadow rounded-lg p-12 text-center">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
      <p class="mt-4 text-sm text-gray-500">Loading leads...</p>
    </div>

    <!-- Leads Table -->
    <div v-else class="bg-white shadow overflow-hidden sm:rounded-md">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stage</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Value</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Source</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-if="leads.length === 0">
            <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
              No leads found. <button @click="showModal = true" class="text-indigo-600 hover:text-indigo-900">Create your first lead</button>
            </td>
          </tr>
          <tr v-for="lead in leads" :key="lead.id" class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ lead.full_name || `${lead.first_name} ${lead.last_name}` }}</div>
              <div class="text-sm text-gray-500">{{ lead.email || 'No email' }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ lead.company || 'N/A' }}</td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span :class="getStageColor(lead.stage)" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full">
                {{ lead.stage?.replace('_', ' ') || 'N/A' }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${{ (lead.value || 0).toLocaleString() }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ lead.source || 'N/A' }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <router-link :to="`/leads/${lead.id}`" class="text-indigo-600 hover:text-indigo-900">View</router-link>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="pagination" class="mt-4 flex justify-between items-center">
      <div class="text-sm text-gray-700">
        Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} results
      </div>
      <div class="flex gap-2">
        <button
          v-if="pagination.prev_page_url"
          @click="fetchLeads(pagination.current_page - 1)"
          class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded text-sm"
        >
          Previous
        </button>
        <button
          v-if="pagination.next_page_url"
          @click="fetchLeads(pagination.current_page + 1)"
          class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded text-sm"
        >
          Next
        </button>
      </div>
    </div>

    <!-- Add/Edit Lead Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
      <div class="relative bg-white rounded-lg shadow-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white border-b px-6 py-4">
          <h3 class="text-lg font-bold text-gray-900">{{ editingLead ? 'Edit Lead' : 'Add Lead' }}</h3>
        </div>
        <form @submit.prevent="saveLead" class="px-6 py-4">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">First Name</label>
              <input v-model="form.first_name" type="text" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Last Name</label>
              <input v-model="form.last_name" type="text" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Company</label>
              <input v-model="form.company" type="text" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Email</label>
              <input v-model="form.email" type="email" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Phone</label>
              <input v-model="form.phone" type="tel" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Source</label>
              <select v-model="form.source" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2">
                <option value="">Select Source</option>
                <option value="website">Website</option>
                <option value="referral">Referral</option>
                <option value="cold_call">Cold Call</option>
                <option value="social_media">Social Media</option>
                <option value="email_campaign">Email Campaign</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Stage</label>
              <select v-model="form.stage" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2">
                <option value="new">New</option>
                <option value="contacted">Contacted</option>
                <option value="qualified">Qualified</option>
                <option value="proposal">Proposal</option>
                <option value="negotiation">Negotiation</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Value</label>
              <input v-model.number="form.value" type="number" step="0.01" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
            </div>
          </div>
          <div class="mt-6 flex justify-end gap-2 border-t pt-4">
            <button type="button" @click="closeModal" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded text-sm font-medium">Cancel</button>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded text-sm font-medium">Save</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'

const router = useRouter()
const leads = ref([])
const loading = ref(false)
const showModal = ref(false)
const showExportModal = ref(false)
const editingLead = ref(null)
const pagination = ref(null)

const filters = ref({
  search: '',
  stage: '',
  source: '',
})

const form = ref({
  first_name: '',
  last_name: '',
  company: '',
  email: '',
  phone: '',
  source: '',
  stage: 'new',
  value: 0,
})

async function fetchLeads(page = 1) {
  try {
    loading.value = true
    const params = {
      page,
      ...Object.fromEntries(
        Object.entries(filters.value).filter(([_, v]) => v !== '' && v !== null)
      )
    }
    const response = await api.get('/leads', { params })
    leads.value = response.data?.data || response.data || []
    if (response.data?.current_page) {
      pagination.value = {
        current_page: response.data.current_page,
        from: response.data.from || 0,
        to: response.data.to || 0,
        total: response.data.total || 0,
        prev_page_url: response.data.prev_page_url,
        next_page_url: response.data.next_page_url,
      }
    } else {
      pagination.value = null
    }
  } catch (error) {
    console.error('Error fetching leads:', error)
    leads.value = []
    pagination.value = null
  } finally {
    loading.value = false
  }
}

async function saveLead() {
  try {
    if (editingLead.value) {
      await api.put(`/leads/${editingLead.value.id}`, form.value)
    } else {
      await api.post('/leads', form.value)
    }
    closeModal()
    await fetchLeads()
  } catch (error) {
    console.error('Error saving lead:', error)
    alert(error.response?.data?.message || 'Failed to save lead. Please try again.')
  }
}

function closeModal() {
  showModal.value = false
  editingLead.value = null
  form.value = {
    first_name: '',
    last_name: '',
    company: '',
    email: '',
    phone: '',
    source: '',
    stage: 'new',
    value: 0,
  }
}

function resetFilters() {
  filters.value = {
    search: '',
    stage: '',
    source: '',
  }
  fetchLeads()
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

onMounted(() => {
  fetchLeads()
})
</script>

