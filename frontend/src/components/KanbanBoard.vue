<template>
  <div class="kanban-board">
    <!-- Board Header -->
    <div class="board-header">
      <h2 class="board-title">Sales Pipeline Kanban</h2>
      <div class="board-controls">
        <div class="view-options">
          <button 
            v-for="option in viewOptions" 
            :key="option.value"
            @click="viewBy = option.value"
            :class="{ active: viewBy === option.value }"
            class="view-btn"
          >
            {{ option.label }}
          </button>
        </div>
        <button @click="refreshBoard" class="refresh-btn" title="Refresh board">
          ⟳ Refresh
        </button>
      </div>
    </div>

    <!-- Swimlanes (if grouped by user) -->
    <div v-if="viewBy === 'user'" class="swimlanes">
      <div v-for="user in assignedUsers" :key="user.id" class="swimlane">
        <div class="swimlane-header">
          <h3 class="swimlane-title">{{ user.name }}</h3>
          <span class="swimlane-count">{{ getLeadCountForUser(user.id) }} leads</span>
        </div>
        <div class="columns-container">
          <kanban-column
            v-for="stage in stages"
            :key="stage"
            :stage="stage"
            :leads="getLeadsForUserAndStage(user.id, stage)"
            @lead-moved="handleLeadMoved"
            @lead-clicked="openLeadDetail"
          />
        </div>
      </div>
    </div>

    <!-- Standard Board (if grouped by stage) -->
    <div v-else class="board-container">
      <div class="columns-wrapper">
        <kanban-column
          v-for="stage in stages"
          :key="stage"
          :stage="stage"
          :leads="getLeadsForStage(stage)"
          @lead-moved="handleLeadMoved"
          @lead-clicked="openLeadDetail"
        />
      </div>
    </div>

    <!-- Lead Detail Modal -->
    <div v-if="selectedLead" class="modal-overlay" @click="closeDetail">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3>{{ selectedLead.full_name }}</h3>
          <button @click="closeDetail" class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
          <div class="lead-info">
            <p><strong>Company:</strong> {{ selectedLead.company }}</p>
            <p><strong>Email:</strong> {{ selectedLead.email }}</p>
            <p><strong>Phone:</strong> {{ selectedLead.phone }}</p>
            <p><strong>Stage:</strong> <span class="stage-badge" :class="'stage-' + selectedLead.stage">{{ formatStage(selectedLead.stage) }}</span></p>
            <p><strong>Value:</strong> ${{ Number(selectedLead.value).toLocaleString() }}</p>
            <p><strong>Probability:</strong> {{ selectedLead.probability }}%</p>
            <p><strong>Source:</strong> {{ selectedLead.source }}</p>
          </div>
          <div class="modal-actions">
            <button @click="editLead" class="action-btn primary">Edit</button>
            <button @click="viewDetails" class="action-btn secondary">View Full</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import KanbanColumn from './KanbanColumn.vue'

export default {
  name: 'KanbanBoard',
  components: {
    KanbanColumn,
  },
  props: {
    apiEndpoint: {
      type: String,
      default: '/api',
    },
  },
  emits: ['lead-updated'],
  setup(props, { emit }) {
    const leads = ref([])
    const viewBy = ref('stage')
    const selectedLead = ref(null)
    const loading = ref(false)

    const stages = ['new', 'contacted', 'qualified', 'proposal', 'negotiation', 'closed_won', 'closed_lost']
    
    const viewOptions = [
      { label: 'By Stage', value: 'stage' },
      { label: 'By Team Member', value: 'user' },
    ]

    const assignedUsers = computed(() => {
      const users = new Map()
      leads.value.forEach(lead => {
        if (lead.assigned_user) {
          if (!users.has(lead.assigned_user.id)) {
            users.set(lead.assigned_user.id, lead.assigned_user)
          }
        }
      })
      return Array.from(users.values())
    })

    const loadLeads = async () => {
      try {
        loading.value = true
        const response = await fetch(`${props.apiEndpoint}/leads?per_page=1000`, {
          headers: {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
          },
        })
        const data = await response.json()
        leads.value = data.data
      } catch (error) {
        console.error('Error loading leads:', error)
      } finally {
        loading.value = false
      }
    }

    const getLeadsForStage = (stage) => {
      return leads.value.filter(lead => lead.stage === stage)
    }

    const getLeadsForUserAndStage = (userId, stage) => {
      return leads.value.filter(lead => lead.assigned_to === userId && lead.stage === stage)
    }

    const getLeadCountForUser = (userId) => {
      return leads.value.filter(lead => lead.assigned_to === userId).length
    }

    const handleLeadMoved = async (payload) => {
      try {
        const response = await fetch(`${props.apiEndpoint}/leads/${payload.leadId}`, {
          method: 'PUT',
          headers: {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({ stage: payload.newStage }),
        })
        const data = await response.json()
        
        // Update local lead
        const leadIndex = leads.value.findIndex(l => l.id === payload.leadId)
        if (leadIndex !== -1) {
          leads.value[leadIndex] = data.data
        }

        emit('lead-updated', data.data)
      } catch (error) {
        console.error('Error updating lead:', error)
      }
    }

    const openLeadDetail = (lead) => {
      selectedLead.value = lead
    }

    const closeDetail = () => {
      selectedLead.value = null
    }

    const editLead = () => {
      // Emit event to open lead edit modal
      emit('lead-updated', selectedLead.value)
      closeDetail()
    }

    const viewDetails = () => {
      // Navigate to full lead detail page
      window.location.href = `/leads/${selectedLead.value.id}`
    }

    const refreshBoard = () => {
      loadLeads()
    }

    const formatStage = (stage) => {
      const stageNames = {
        'new': 'New',
        'contacted': 'Contacted',
        'qualified': 'Qualified',
        'proposal': 'Proposal',
        'negotiation': 'Negotiation',
        'closed_won': 'Won',
        'closed_lost': 'Lost',
      }
      return stageNames[stage] || stage
    }

    onMounted(() => {
      loadLeads()
    })

    return {
      leads,
      stages,
      viewBy,
      viewOptions,
      selectedLead,
      loading,
      assignedUsers,
      getLeadsForStage,
      getLeadsForUserAndStage,
      getLeadCountForUser,
      handleLeadMoved,
      openLeadDetail,
      closeDetail,
      editLead,
      viewDetails,
      refreshBoard,
      formatStage,
    }
  },
}
</script>

<style scoped>
.kanban-board {
  padding: 20px;
  background: #f5f5f5;
  min-height: 100vh;
}

.board-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

.board-title {
  margin: 0;
  font-size: 28px;
  font-weight: 700;
  color: #333;
}

.board-controls {
  display: flex;
  gap: 20px;
  align-items: center;
}

.view-options {
  display: flex;
  gap: 10px;
}

.view-btn {
  padding: 10px 16px;
  border: 1px solid #ddd;
  background: white;
  cursor: pointer;
  border-radius: 4px;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.3s;
}

.view-btn:hover {
  background: #f9f9f9;
}

.view-btn.active {
  background: #2196F3;
  color: white;
  border-color: #2196F3;
}

.refresh-btn {
  padding: 10px 16px;
  border: 1px solid #4CAF50;
  background: white;
  color: #4CAF50;
  cursor: pointer;
  border-radius: 4px;
  font-weight: 500;
  transition: all 0.3s;
}

.refresh-btn:hover {
  background: #4CAF50;
  color: white;
}

.board-container {
  overflow-x: auto;
  background: white;
  border-radius: 8px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.columns-wrapper {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 20px;
  min-width: max-content;
}

/* Swimlanes */
.swimlanes {
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.swimlane {
  border-bottom: 1px solid #eee;
}

.swimlane:last-child {
  border-bottom: none;
}

.swimlane-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 15px 20px;
}

.swimlane-title {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
}

.swimlane-count {
  font-size: 12px;
  opacity: 0.9;
  background: rgba(255, 255, 255, 0.2);
  padding: 4px 8px;
  border-radius: 12px;
}

.columns-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 15px;
  padding: 20px;
  background: #fafafa;
  overflow-x: auto;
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
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px;
  border-bottom: 1px solid #eee;
}

.modal-header h3 {
  margin: 0;
  font-size: 18px;
  color: #333;
}

.close-btn {
  background: none;
  border: none;
  font-size: 28px;
  cursor: pointer;
  color: #999;
}

.close-btn:hover {
  color: #333;
}

.modal-body {
  padding: 20px;
}

.lead-info {
  margin-bottom: 20px;
}

.lead-info p {
  margin: 10px 0;
  font-size: 14px;
  color: #666;
}

.lead-info strong {
  color: #333;
}

.stage-badge {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 600;
  color: white;
}

.stage-new {
  background: #FFC107;
}

.stage-contacted {
  background: #2196F3;
}

.stage-qualified {
  background: #4CAF50;
}

.stage-proposal {
  background: #FF9800;
}

.stage-negotiation {
  background: #9C27B0;
}

.stage-closed_won {
  background: #4CAF50;
}

.stage-closed_lost {
  background: #F44336;
}

.modal-actions {
  display: flex;
  gap: 10px;
}

.action-btn {
  flex: 1;
  padding: 10px 16px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.3s;
}

.action-btn.primary {
  background: #2196F3;
  color: white;
}

.action-btn.primary:hover {
  background: #1976D2;
}

.action-btn.secondary {
  background: #f0f0f0;
  color: #333;
}

.action-btn.secondary:hover {
  background: #e0e0e0;
}
</style>
