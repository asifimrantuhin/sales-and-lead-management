<template>
  <div class="px-4 py-6 sm:px-0">
    <div class="mb-6 flex justify-between items-center">
      <h2 class="text-2xl font-bold text-gray-900">Reminders</h2>
      <button
        @click="showModal = true"
        class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded text-sm"
      >
        Add Reminder
      </button>
    </div>

    <div v-if="loading" class="text-center py-12">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
    </div>

    <div v-else class="space-y-4">
      <div
        v-for="reminder in reminders"
        :key="reminder.id"
        class="bg-white shadow rounded-lg p-6"
      >
        <div class="flex justify-between items-start">
          <div class="flex-1">
            <p class="text-lg font-medium text-gray-900">{{ reminder.message }}</p>
            <p class="text-sm text-gray-500 mt-1">
              Lead: {{ reminder.lead?.first_name }} {{ reminder.lead?.last_name }}
            </p>
            <p class="text-sm text-gray-500">
              Due: {{ formatDate(reminder.remind_at) }}
            </p>
          </div>
          <div class="flex gap-2">
            <button
              v-if="!reminder.is_completed"
              @click="completeReminder(reminder.id)"
              class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm"
            >
              Complete
            </button>
            <button
              @click="deleteReminder(reminder.id)"
              class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded text-sm"
            >
              Delete
            </button>
          </div>
        </div>
        <div v-if="reminder.is_completed" class="mt-2">
          <span class="text-sm text-green-600">Completed</span>
        </div>
      </div>

      <p v-if="!reminders.length" class="text-center text-gray-500 py-12">No reminders</p>
    </div>

    <!-- Add Reminder Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4">
      <div class="relative bg-white rounded-lg shadow-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white border-b px-6 py-4">
          <h3 class="text-lg font-bold text-gray-900">Add Reminder</h3>
        </div>
        <form @submit.prevent="saveReminder" class="px-6 py-4">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Lead ID</label>
              <input v-model.number="form.lead_id" type="number" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Message</label>
              <textarea v-model="form.message" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" rows="3"></textarea>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Remind At</label>
              <input v-model="form.remind_at" type="datetime-local" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2" />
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
import api from '../services/api'

const loading = ref(true)
const reminders = ref([])
const showModal = ref(false)

const form = ref({
  lead_id: null,
  message: '',
  remind_at: '',
})

async function fetchReminders() {
  try {
    loading.value = true
    const response = await api.get('/reminders')
    reminders.value = response.data
  } catch (error) {
    console.error('Error fetching reminders:', error)
  } finally {
    loading.value = false
  }
}

async function saveReminder() {
  try {
    await api.post('/reminders', {
      ...form.value,
      remind_at: new Date(form.value.remind_at).toISOString()
    })
    closeModal()
    await fetchReminders()
  } catch (error) {
    console.error('Error saving reminder:', error)
    alert(error.response?.data?.message || 'Failed to save reminder. Please try again.')
  }
}

async function completeReminder(id) {
  try {
    await api.put(`/reminders/${id}`, { is_completed: true })
    fetchReminders()
  } catch (error) {
    console.error('Error completing reminder:', error)
  }
}

async function deleteReminder(id) {
  if (!confirm('Are you sure you want to delete this reminder?')) return

  try {
    await api.delete(`/reminders/${id}`)
    fetchReminders()
  } catch (error) {
    console.error('Error deleting reminder:', error)
  }
}

function closeModal() {
  showModal.value = false
  form.value = {
    lead_id: null,
    message: '',
    remind_at: '',
  }
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString()
}

onMounted(() => {
  fetchReminders()
})
</script>

