<template>
  <div class="activity-timeline">
    <!-- Timeline Header -->
    <div class="timeline-header">
      <h3 class="timeline-title">Activity Timeline</h3>
      <div class="timeline-controls">
        <div class="filter-group">
          <select v-model="selectedFilter" class="filter-select" @change="filterActivities">
            <option value="">All Activities</option>
            <option value="created">Created</option>
            <option value="stage_change">Stage Changes</option>
            <option value="communication">Communications</option>
            <option value="note_added">Notes</option>
            <option value="reminder_set">Reminders</option>
          </select>
        </div>
        <button @click="toggleRefresh" :class="{ active: autoRefresh }" class="refresh-btn" title="Toggle auto-refresh">
          ⟳
        </button>
      </div>
    </div>

    <!-- Activities List -->
    <div class="timeline-container">
      <div v-if="filteredActivities.length === 0" class="no-activities">
        <p>No activities found</p>
      </div>

      <div v-else class="activities-list">
        <div v-for="activity in filteredActivities" :key="activity.id" class="activity-item">
          <!-- Activity Icon/Badge -->
          <div class="activity-badge" :class="getActivityClass(activity.type)">
            <span class="badge-icon">{{ getActivityIcon(activity.type) }}</span>
          </div>

          <!-- Activity Content -->
          <div class="activity-content">
            <div class="activity-header">
              <span class="activity-user">{{ activity.user.name }}</span>
              <span class="activity-time" :title="formatFullDate(activity.created_at)">
                {{ formatRelativeTime(activity.created_at) }}
              </span>
            </div>

            <div class="activity-description">
              <p>{{ activity.description }}</p>

              <!-- Metadata Details -->
              <div v-if="activity.metadata" class="activity-metadata">
                <div v-if="activity.metadata.old_stage" class="metadata-item">
                  <span class="label">Stage:</span>
                  <span class="old-value">{{ formatStage(activity.metadata.old_stage) }}</span>
                  <span class="arrow">→</span>
                  <span class="new-value">{{ formatStage(activity.metadata.new_stage) }}</span>
                </div>
              </div>
            </div>

            <!-- Quick Actions -->
            <div class="activity-actions">
              <button @click="editActivity(activity)" class="action-btn edit-btn" v-if="canEdit(activity)">
                Edit
              </button>
              <button @click="deleteActivity(activity)" class="action-btn delete-btn" v-if="canDelete(activity)">
                Delete
              </button>
              <button @click="showDetails(activity)" class="action-btn details-btn">
                Details
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Load More -->
    <div v-if="hasMore" class="load-more">
      <button @click="loadMore" :disabled="loading" class="load-more-btn">
        {{ loading ? 'Loading...' : 'Load More' }}
      </button>
    </div>

    <!-- Activity Details Modal -->
    <div v-if="selectedActivity" class="modal-overlay" @click="closeDetails">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h4>Activity Details</h4>
          <button @click="closeDetails" class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
          <div class="detail-row">
            <span class="detail-label">Type:</span>
            <span class="detail-value">{{ formatActivityType(selectedActivity.type) }}</span>
          </div>
          <div class="detail-row">
            <span class="detail-label">User:</span>
            <span class="detail-value">{{ selectedActivity.user.name }}</span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Time:</span>
            <span class="detail-value">{{ formatFullDate(selectedActivity.created_at) }}</span>
          </div>
          <div class="detail-row full-width">
            <span class="detail-label">Description:</span>
            <p class="detail-value">{{ selectedActivity.description }}</p>
          </div>
          <div v-if="selectedActivity.metadata" class="detail-row full-width">
            <span class="detail-label">Details:</span>
            <pre class="detail-value">{{ JSON.stringify(selectedActivity.metadata, null, 2) }}</pre>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { formatDistanceToNow, format } from 'date-fns'

export default {
  name: 'ActivityTimeline',
  props: {
    leadId: {
      type: Number,
      required: true,
    },
    apiEndpoint: {
      type: String,
      default: '/api/leads',
    },
  },
  emits: ['activity-updated', 'activity-deleted'],
  setup(props, { emit }) {
    const activities = ref([])
    const selectedFilter = ref('')
    const selectedActivity = ref(null)
    const loading = ref(false)
    const hasMore = ref(true)
    const page = ref(1)
    const autoRefresh = ref(false)
    let refreshInterval = null

    const filteredActivities = computed(() => {
      if (!selectedFilter.value) return activities.value
      return activities.value.filter(a => a.type === selectedFilter.value)
    })

    const loadActivities = async () => {
      try {
        loading.value = true
        const url = `${props.apiEndpoint}/${props.leadId}/activities?page=${page.value}`
        const response = await fetch(url, {
          headers: {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
          },
        })
        const data = await response.json()

        if (page.value === 1) {
          activities.value = data.data
        } else {
          activities.value = [...activities.value, ...data.data]
        }

        hasMore.value = page.value < data.last_page
      } catch (error) {
        console.error('Error loading activities:', error)
      } finally {
        loading.value = false
      }
    }

    const filterActivities = () => {
      page.value = 1
      loadActivities()
    }

    const loadMore = () => {
      page.value++
      loadActivities()
    }

    const editActivity = (activity) => {
      emit('activity-updated', activity)
    }

    const deleteActivity = async (activity) => {
      if (!confirm('Are you sure you want to delete this activity?')) return

      try {
        await fetch(`${props.apiEndpoint}/${props.leadId}/activities/${activity.id}`, {
          method: 'DELETE',
          headers: {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
          },
        })
        activities.value = activities.value.filter(a => a.id !== activity.id)
        emit('activity-deleted', activity)
      } catch (error) {
        console.error('Error deleting activity:', error)
      }
    }

    const showDetails = (activity) => {
      selectedActivity.value = activity
    }

    const closeDetails = () => {
      selectedActivity.value = null
    }

    const toggleRefresh = () => {
      autoRefresh.value = !autoRefresh.value
      if (autoRefresh.value) {
        refreshInterval = setInterval(loadActivities, 30000) // Refresh every 30 seconds
      } else {
        clearInterval(refreshInterval)
      }
    }

    const getActivityIcon = (type) => {
      const icons = {
        created: '✨',
        stage_change: '📊',
        communication: '💬',
        note_added: '📝',
        reminder_set: '⏰',
        call: '☎️',
        email: '✉️',
        meeting: '📅',
      }
      return icons[type] || '📌'
    }

    const getActivityClass = (type) => {
      return {
        'badge-created': type === 'created',
        'badge-stage': type === 'stage_change',
        'badge-communication': type === 'communication',
        'badge-note': type === 'note_added',
        'badge-reminder': type === 'reminder_set',
      }
    }

    const formatActivityType = (type) => {
      const types = {
        created: 'Lead Created',
        stage_change: 'Stage Changed',
        communication: 'Communication',
        note_added: 'Note Added',
        reminder_set: 'Reminder Set',
      }
      return types[type] || type
    }

    const formatStage = (stage) => {
      return stage.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
    }

    const formatRelativeTime = (date) => {
      return formatDistanceToNow(new Date(date), { addSuffix: true })
    }

    const formatFullDate = (date) => {
      return format(new Date(date), 'PPpp')
    }

    const canEdit = (activity) => {
      return ['note_added'].includes(activity.type)
    }

    const canDelete = (activity) => {
      return ['note_added'].includes(activity.type)
    }

    onMounted(() => {
      loadActivities()
    })

    onUnmounted(() => {
      if (refreshInterval) {
        clearInterval(refreshInterval)
      }
    })

    return {
      activities,
      filteredActivities,
      selectedFilter,
      selectedActivity,
      loading,
      hasMore,
      autoRefresh,
      filterActivities,
      loadMore,
      editActivity,
      deleteActivity,
      showDetails,
      closeDetails,
      toggleRefresh,
      getActivityIcon,
      getActivityClass,
      formatActivityType,
      formatStage,
      formatRelativeTime,
      formatFullDate,
      canEdit,
      canDelete,
    }
  },
}
</script>

<style scoped>
.activity-timeline {
  background: #fff;
  border-radius: 8px;
  padding: 20px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.timeline-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  border-bottom: 2px solid #f0f0f0;
  padding-bottom: 15px;
}

.timeline-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #333;
}

.timeline-controls {
  display: flex;
  gap: 10px;
  align-items: center;
}

.filter-group {
  display: flex;
  gap: 5px;
}

.filter-select {
  padding: 8px 12px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 14px;
  cursor: pointer;
  background: white;
}

.refresh-btn {
  padding: 8px 12px;
  border: 1px solid #ddd;
  border-radius: 4px;
  background: white;
  cursor: pointer;
  font-size: 16px;
  transition: all 0.3s;
}

.refresh-btn:hover {
  background: #f5f5f5;
}

.refresh-btn.active {
  background: #4CAF50;
  color: white;
  border-color: #4CAF50;
}

.timeline-container {
  position: relative;
}

.no-activities {
  text-align: center;
  padding: 40px 20px;
  color: #999;
}

.activities-list {
  position: relative;
  padding-left: 40px;
}

.activities-list::before {
  content: '';
  position: absolute;
  left: 12px;
  top: 0;
  bottom: 0;
  width: 2px;
  background: linear-gradient(to bottom, #4CAF50, #2196F3);
}

.activity-item {
  display: flex;
  gap: 15px;
  margin-bottom: 25px;
  position: relative;
}

.activity-badge {
  position: absolute;
  left: -32px;
  top: 0;
  width: 28px;
  height: 28px;
  background: white;
  border: 3px solid #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  z-index: 2;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.badge-created {
  background: #FFE082;
  border-color: #FBC02D;
}

.badge-stage {
  background: #81C784;
  border-color: #388E3C;
}

.badge-communication {
  background: #64B5F6;
  border-color: #1976D2;
}

.badge-note {
  background: #E1BEE7;
  border-color: #7B1FA2;
}

.badge-reminder {
  background: #FFAB91;
  border-color: #D84315;
}

.activity-content {
  flex: 1;
  padding: 12px 15px;
  background: #f9f9f9;
  border-radius: 6px;
  border-left: 3px solid #e0e0e0;
}

.activity-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 8px;
}

.activity-user {
  font-weight: 600;
  color: #333;
  font-size: 14px;
}

.activity-time {
  color: #999;
  font-size: 12px;
  cursor: help;
}

.activity-description {
  margin-bottom: 10px;
}

.activity-description p {
  margin: 0;
  color: #666;
  font-size: 14px;
  line-height: 1.5;
}

.activity-metadata {
  margin-top: 8px;
  padding-top: 8px;
  border-top: 1px solid #eee;
  font-size: 13px;
}

.metadata-item {
  color: #666;
  display: flex;
  gap: 6px;
  align-items: center;
}

.metadata-item .label {
  font-weight: 500;
}

.metadata-item .old-value {
  background: #ffebee;
  padding: 2px 6px;
  border-radius: 3px;
}

.metadata-item .new-value {
  background: #e8f5e9;
  padding: 2px 6px;
  border-radius: 3px;
}

.metadata-item .arrow {
  color: #999;
}

.activity-actions {
  display: flex;
  gap: 8px;
  margin-top: 10px;
}

.action-btn {
  padding: 6px 12px;
  border: 1px solid #ddd;
  border-radius: 4px;
  background: white;
  cursor: pointer;
  font-size: 12px;
  transition: all 0.3s;
}

.action-btn:hover {
  background: #f5f5f5;
}

.edit-btn {
  color: #1976D2;
  border-color: #1976D2;
}

.edit-btn:hover {
  background: #E3F2FD;
}

.delete-btn {
  color: #D32F2F;
  border-color: #D32F2F;
}

.delete-btn:hover {
  background: #FFEBEE;
}

.details-btn {
  color: #7B1FA2;
  border-color: #7B1FA2;
}

.details-btn:hover {
  background: #F3E5F5;
}

.load-more {
  text-align: center;
  margin-top: 20px;
  padding-top: 20px;
  border-top: 1px solid #eee;
}

.load-more-btn {
  padding: 10px 20px;
  border: 1px solid #4CAF50;
  border-radius: 4px;
  background: white;
  color: #4CAF50;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.3s;
}

.load-more-btn:hover:not(:disabled) {
  background: #4CAF50;
  color: white;
}

.load-more-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: white;
  border-radius: 8px;
  max-width: 500px;
  width: 90%;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px;
  border-bottom: 1px solid #eee;
}

.modal-header h4 {
  margin: 0;
  font-size: 16px;
}

.close-btn {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #999;
}

.close-btn:hover {
  color: #333;
}

.modal-body {
  padding: 20px;
}

.detail-row {
  display: grid;
  grid-template-columns: 120px 1fr;
  gap: 15px;
  margin-bottom: 15px;
  align-items: start;
}

.detail-row.full-width {
  grid-template-columns: 1fr;
  gap: 8px;
}

.detail-label {
  font-weight: 600;
  color: #333;
  font-size: 14px;
}

.detail-value {
  color: #666;
  font-size: 14px;
}

.detail-value pre {
  background: #f5f5f5;
  padding: 10px;
  border-radius: 4px;
  overflow-x: auto;
  margin: 0;
  font-size: 12px;
}
</style>
