<template>
  <div
    class="lead-card"
    draggable="true"
    @dragstart="$emit('dragstart', $event)"
    @dragend="$emit('dragend', $event)"
    @click="$emit('click', lead)"
  >
    <div class="card-header">
      <h5 class="lead-name">{{ lead.full_name }}</h5>
      <span class="lead-score" v-if="lead.score" :class="'score-' + getScoreLevel(lead.score)">
        {{ lead.score }}
      </span>
    </div>

    <div class="card-company">
      <span class="company-icon">🏢</span>
      <span class="company-name">{{ lead.company || 'No company' }}</span>
    </div>

    <div class="card-contact">
      <div class="contact-item" v-if="lead.email">
        <span class="contact-icon">✉</span>
        <span class="contact-value" :title="lead.email">{{ truncateEmail(lead.email) }}</span>
      </div>
      <div class="contact-item" v-if="lead.phone">
        <span class="contact-icon">📞</span>
        <span class="contact-value">{{ lead.phone }}</span>
      </div>
    </div>

    <div class="card-metrics">
      <div class="metric">
        <span class="metric-label">Value</span>
        <span class="metric-value">${{ formatValue(lead.value) }}</span>
      </div>
      <div class="metric">
        <span class="metric-label">Prob.</span>
        <span class="metric-value">{{ lead.probability }}%</span>
      </div>
    </div>

    <div class="card-progress">
      <div class="progress-bar">
        <div class="progress-fill" :style="{ width: lead.probability + '%' }"></div>
      </div>
      <span class="progress-label">{{ lead.probability }}% likely</span>
    </div>

    <div class="card-footer">
      <span class="source-badge" :class="'source-' + (lead.source || 'unknown')">
        {{ lead.source || 'Unknown' }}
      </span>
      <span v-if="lead.days_in_stage" class="days-badge">{{ lead.days_in_stage }}d</span>
    </div>
  </div>
</template>

<script>
export default {
  name: 'LeadCard',
  props: {
    lead: {
      type: Object,
      required: true,
    },
    stage: {
      type: String,
      required: true,
    },
  },
  emits: ['click', 'dragstart', 'dragend'],
  setup(props) {
    const getScoreLevel = (score) => {
      if (score >= 80) return 'hot'
      if (score >= 50) return 'warm'
      return 'cold'
    }

    const truncateEmail = (email) => {
      if (!email) return ''
      return email.length > 20 ? email.substring(0, 17) + '...' : email
    }

    const formatValue = (value) => {
      const num = parseFloat(value)
      if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M'
      }
      if (num >= 1000) {
        return (num / 1000).toFixed(0) + 'K'
      }
      return num.toLocaleString()
    }

    return {
      getScoreLevel,
      truncateEmail,
      formatValue,
    }
  },
}
</script>

<style scoped>
.lead-card {
  background: white;
  border-radius: 6px;
  border: 1px solid #ddd;
  padding: 12px;
  cursor: move;
  transition: all 0.2s;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.lead-card:hover {
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
  transform: translateY(-2px);
  border-color: #bbb;
}

.lead-card:active {
  cursor: grabbing;
  opacity: 0.8;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: 8px;
}

.lead-name {
  margin: 0;
  font-size: 14px;
  font-weight: 700;
  color: #333;
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lead-score {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  height: 28px;
  border-radius: 50%;
  font-size: 12px;
  font-weight: 700;
  color: white;
  flex-shrink: 0;
}

.score-hot {
  background: #F44336;
}

.score-warm {
  background: #FF9800;
}

.score-cold {
  background: #2196F3;
}

.card-company {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: #666;
  margin-bottom: 8px;
  overflow: hidden;
}

.company-icon {
  flex-shrink: 0;
}

.company-name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card-contact {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 12px;
  margin-bottom: 8px;
}

.contact-item {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #666;
  overflow: hidden;
}

.contact-icon {
  flex-shrink: 0;
  font-size: 13px;
}

.contact-value {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card-metrics {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin-bottom: 8px;
  padding: 8px;
  background: #f8f9fa;
  border-radius: 4px;
}

.metric {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.metric-label {
  font-size: 11px;
  color: #999;
  font-weight: 500;
  text-transform: uppercase;
}

.metric-value {
  font-size: 13px;
  font-weight: 700;
  color: #333;
}

.card-progress {
  margin-bottom: 8px;
}

.progress-bar {
  height: 6px;
  background: #eee;
  border-radius: 3px;
  overflow: hidden;
  margin-bottom: 4px;
}

.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #4CAF50 0%, #8BC34A 100%);
  transition: width 0.3s;
}

.progress-label {
  font-size: 11px;
  color: #999;
}

.card-footer {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.source-badge,
.days-badge {
  display: inline-block;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

.source-badge {
  background: #e3f2fd;
  color: #2196F3;
}

.source-phone {
  background: #f3e5f5;
  color: #9C27B0;
}

.source-email {
  background: #e8f5e9;
  color: #4CAF50;
}

.source-referral {
  background: #fff3e0;
  color: #FF9800;
}

.days-badge {
  background: #ffebee;
  color: #F44336;
  margin-left: auto;
}

/* Drag states */
.lead-card[draggable='true']::-moz-selection {
  background: transparent;
}

.lead-card[draggable='true']::selection {
  background: transparent;
}
</style>
