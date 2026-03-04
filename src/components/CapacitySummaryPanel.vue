<template>
  <div class="capacity-summary-panel" v-loading="loading">
    <el-card shadow="never" class="summary-shell">
      <template #header>
        <div class="summary-header">
          <div class="summary-title">库容汇总</div>
          <el-button type="primary" text @click="emit('refresh')">刷新</el-button>
        </div>
      </template>

      <div class="summary-grid">
        <div v-for="card in normalizedCards" :key="card.key" class="summary-card">
          <div class="summary-card-head">
            <div class="summary-card-title">{{ card.title }}</div>
            <div class="summary-date">数据日期：{{ resolveDateLabel(card.key, card.sourceDate) }}</div>
          </div>

          <div class="summary-kpi-grid">
            <div class="kpi-main-unused">
              <div class="kpi-label">未使用库容</div>
              <div class="kpi-value">{{ formatNumber(card.unusedCapacity) }} m³</div>
            </div>
          </div>

          <div class="kpi-sub-grid">
            <div class="kpi-sub-item">
              <span class="sub-label">利用率</span>
              <span class="sub-value">{{ formatPercent(card.usageRate, 2) }}</span>
            </div>
            <div class="kpi-sub-item">
              <span class="sub-label">总库容</span>
              <span class="sub-value">{{ formatNumber(card.totalCapacity) }} m³</span>
            </div>
            <div class="kpi-sub-item">
              <span class="sub-label">已使用库容</span>
              <span class="sub-value">{{ formatNumber(card.usedCapacity) }} m³</span>
            </div>
          </div>

          <div v-if="resolveEmpty(card.key, card.empty)" class="summary-empty-tip">
            所选日期无有效数据，当前按 0 展示
          </div>
        </div>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  cards: {
    type: Array,
    default: () => []
  },
  loading: {
    type: Boolean,
    default: false
  },
  dateMap: {
    type: Object,
    default: () => ({})
  },
  emptyMap: {
    type: Object,
    default: () => ({})
  }
})

const emit = defineEmits(['refresh'])

const CARD_ORDER = ['wuhan', 'huanggang', 'tianmen']

const normalizedCards = computed(() => {
  const source = Array.isArray(props.cards) ? props.cards : []
  const map = new Map(source.map((item) => [item?.key, item]))

  return CARD_ORDER.map((key) => {
    const matched = map.get(key) || {}
    const totalCapacity = toSafeNumber(matched.totalCapacity)
    const usedCapacity = toSafeNumber(matched.usedCapacity)
    const unusedCapacity = toSafeNumber(matched.unusedCapacity)

    return {
      key,
      title: matched.title || getDefaultTitle(key),
      totalCapacity,
      usedCapacity,
      unusedCapacity,
      usageRate: getUsageRate(totalCapacity, usedCapacity),
      sourceDate: matched.sourceDate || '',
      empty: Boolean(matched.empty)
    }
  })
})

function getDefaultTitle(key) {
  if (key === 'wuhan') return '武汉仓'
  if (key === 'huanggang') return '黄冈仓'
  return '天门仓'
}

function toSafeNumber(value) {
  if (value === null || value === undefined || value === '') return 0

  if (Array.isArray(value)) {
    if (value.length === 0) return 0
    return toSafeNumber(value[0])
  }

  if (typeof value === 'object') {
    if (typeof value.value === 'number' || typeof value.value === 'string') {
      return toSafeNumber(value.value)
    }
    if (typeof value.text === 'number' || typeof value.text === 'string') {
      return toSafeNumber(value.text)
    }
    return 0
  }

  if (typeof value === 'string') {
    const normalized = value.replaceAll(',', '').trim()
    const parsed = Number(normalized)
    if (Number.isFinite(parsed)) return parsed
    const cleaned = normalized.replace(/[^\d.-]/g, '')
    if (!cleaned || cleaned === '-' || cleaned === '.' || cleaned === '-.') return 0
    const cleanedParsed = Number(cleaned)
    return Number.isFinite(cleanedParsed) ? cleanedParsed : 0
  }

  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

function clamp(value, min = 0, max = 1) {
  return Math.min(max, Math.max(min, value))
}

function getUsageRate(totalCapacity, usedCapacity) {
  const total = toSafeNumber(totalCapacity)
  const used = toSafeNumber(usedCapacity)
  if (total <= 0) return 0
  return clamp(used / total, 0, 1)
}

function formatPercent(ratio, decimals = 2) {
  const normalized = clamp(toSafeNumber(ratio), 0, 1)
  return `${(normalized * 100).toFixed(decimals)}%`
}

function formatNumber(value, decimals = 0) {
  const parsed = toSafeNumber(value)
  return parsed.toLocaleString('zh-CN', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals
  })
}

function resolveDateLabel(cardKey, fallback) {
  const date = props.dateMap?.[cardKey] || fallback
  return date || '-'
}

function resolveEmpty(cardKey, fallback) {
  return Boolean(props.emptyMap?.[cardKey] ?? fallback)
}
</script>

<style scoped>
.capacity-summary-panel {
  margin: 14px 16px 20px;
}

.summary-shell {
  border: 1px solid #e5eaf3;
}

.summary-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.summary-title {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.summary-card {
  border: 1px solid #edf1f7;
  border-radius: 10px;
  background: #f8fafc;
  padding: 12px;
}

.summary-card-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
}

.summary-card-title {
  font-size: 15px;
  font-weight: 700;
  color: #303133;
}

.summary-date {
  font-size: 12px;
  color: #909399;
  white-space: nowrap;
}

.summary-kpi-grid {
  margin-top: 10px;
  display: block;
}

.kpi-main-unused {
  border-radius: 8px;
  padding: 10px 10px 8px;
  background: #ecf5ff;
  border: 1px solid #d9ecff;
}

.kpi-label {
  font-size: 12px;
  color: #606266;
}

.kpi-value {
  margin-top: 6px;
  font-size: 28px;
  line-height: 1;
  font-weight: 700;
  color: #1f6feb;
}

.kpi-sub-grid {
  margin-top: 10px;
  border: 1px solid #edf1f7;
  border-radius: 8px;
  background: #fff;
}

.kpi-sub-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 10px;
}

.kpi-sub-item + .kpi-sub-item {
  border-top: 1px dashed #edf1f7;
}

.sub-label {
  font-size: 12px;
  color: #909399;
}

.sub-value {
  font-size: 14px;
  color: #303133;
  font-weight: 600;
}

.summary-empty-tip {
  margin-top: 8px;
  font-size: 12px;
  color: #e6a23c;
}
</style>
