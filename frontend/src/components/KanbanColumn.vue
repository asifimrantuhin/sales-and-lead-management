<template>
  <div class="kanban-column">
    <div class="column-header">
      <div class="header-title">
        <h4 class="stage-name">{{ formatStage(stage) }}</h4>
        <span class="lead-count">{{ leads.length }}</span>
      </div>
      <div class="column-stats">
        <span class="total-value">${{ formatCurrency(totalValue) }}</span>
      </div>
    </div>

    <div
      class="column-body"
      @dragover.prevent="isDraggingOver = true"
      @dragleave="isDraggingOver = false"
      @drop="handleDrop"
      :class="{ 'dragging-over': isDraggingOver }"
    >
      <transition-group name="lead-list">
        <lead-card
          v-for="lead in leads"
          :key="lead.id"
          :lead="lead"
          :stage="stage"
          @click="$emit('lead-clicked', lead)"
          @dragstart="startDrag($event, lead)"
          @dragend="endDrag"
        />
      </transition-group>

      <div v-if="leads.length === 0" class="empty-state">
        <p>No leads</p>
      </div>
    </div>

    <div class="column-footer">
      <span class="footer-stat">{{ leads.length }} lead(s)</span>
      <span class="footer-stat">Avg: {{ averageProbability }}%</span>
    </div>
  </div>
</template>

<script>
import { ref, computed } from 'vue'
import LeadCard from './LeadCard.vue'

export default {
  name: 'KanbanColumn',
  components: {
    LeadCard,
  },
  props: {
    stage: {
      type: String,
      required: true,
    },
    leads: {
      type: Array,
      default: () => [],
    },
  },
  emits: ['lead-moved', 'lead-clicked'],
  setup(props, { emit }) {
    const isDraggingOver = ref(false)
    let draggedLead = null

    const totalValue = computed(() => {
      return props.leads.reduce((sum, lead) => sum + (parseFloat(lead.value) || 0), 0)
    })

    const averageProbability = computed(() => {
      if (props.leads.length === 0) return 0
      const sum = props.leads.reduce((total, lead) => total + (lead.probability || 0), 0)
      return Math.round(sum / props.leads.length)
    })

    const startDrag = (event, lead) => {
      draggedLead = lead
      event.dataTransfer.effectAllowed = 'move'
      event.dataTransfer.setData('text/plain', lead.id)
    }

    const endDrag = () => {
      isDraggingOver.value = false
      draggedLead = null
    }

    const handleDrop = (event) => {
      event.preventDefault()
      isDraggingOver.value = false

      if (draggedLead && draggedLead.stage !== props.stage) {
        emit('lead-moved', {
          leadId: draggedLead.id,
          newStage: props.stage,
        })
      }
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

    const formatCurrency = (value) => {
      return (value / 1000).toFixed(1) + 'K'
    }

    return {
      isDraggingOver,
      totalValue,
      averageProbability,
      startDrag,
      endDrag,
      handleDrop,
      formatStage,
      formatCurrency,
    }
  },
}
</script>

<style scoped>
.kanban-column {
  background: #f8f9fa;
  border-radius: 6px;
  border: 1px solid #ddd;
  display: flex;
  flex-direction: column;
  min-height: 500px;
  max-height: 80vh;
  overflow: hidden;
  transition: all 0.3s;
}

.column-header {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 16px;
  border-radius: 6px 6px 0 0;
  flex-shrink: 0;
}

.header-title {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}

.stage-name {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
}

.lead-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 12px;
  padding: 2px 8px;
  font-size: 12px;
  font-weight: 600;
  min-width: 24px;
}

.column-stats {
  font-size: 13px;
  opacity: 0.95;
}

.total-value {
  font-weight: 600;
}

.column-body {
  flex: 1;
  overflow-y: auto;
  padding: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  transition: background-color 0.3s;
}

.column-body.dragging-over {
  background: rgba(33, 150, 243, 0.05);
  border-top: 2px solid #2196F3;
}

.empty-state {
  display: flex;
  align-items: center;
  justify-content: center;
  color: #999;
  font-size: 14px;
  min-height: 200px;
}

.empty-state p {
  margin: 0;
}

.column-footer {
  display: flex;
  justify-content: space-between;
  background: #f0f0f0;
  padding: 12px 16px;
  border-top: 1px solid #ddd;
  font-size: 12px;
  color: #666;
  flex-shrink: 0;
  border-radius: 0 0 6px 6px;
}

.footer-stat {
  font-weight: 500;
}

/* Drag and Drop Transitions */
.lead-list-enter-active,
.lead-list-leave-active {
  transition: all 0.3s ease;
}

.lead-list-enter-from {
  opacity: 0;
  transform: translateY(-10px);
}

.lead-list-leave-to {
  opacity: 0;
  transform: translateX(30px);
}

/* Scrollbar Styling */
.column-body::-webkit-scrollbar {
  width: 6px;
}

.column-body::-webkit-scrollbar-track {
  background: transparent;
}

.column-body::-webkit-scrollbar-thumb {
  background: #ccc;
  border-radius: 3px;
}

.column-body::-webkit-scrollbar-thumb:hover {
  background: #999;
}
</style>
