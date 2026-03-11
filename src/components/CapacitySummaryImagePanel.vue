<template>
  <div class="summary-image-shell" data-summary-image-root>
    <div class="summary-header">
      <div class="summary-title">库容汇总</div>
      <div class="summary-generated-at">生成时间：{{ generatedAt || '-' }}</div>
    </div>

    <div class="summary-grid">
      <div v-for="card in normalizedCards" :key="card.key" class="summary-card">
        <div class="summary-card-head">
          <div class="summary-card-title">{{ card.title }}</div>
          <div class="summary-date">数据日期：{{ card.sourceDate || '-' }}</div>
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
            <span class="sub-value">{{ formatPercent(card.usageRate) }}</span>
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

        <div v-if="card.empty && card.emptyMessage" class="summary-empty-tip">
          {{ card.emptyMessage }}
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  generatedAt: {
    type: String,
    default: ''
  },
  cards: {
    type: Array,
    default: () => []
  }
})

const CARD_ORDER = ['wuhan', 'huanggang', 'tianmen']
const DEFAULT_TITLES = {
  wuhan: '武汉仓库容数据',
  huanggang: '黄冈仓库容数据',
  tianmen: '天门仓库容数据'
}

const normalizedCards = computed(() => {
  const source = Array.isArray(props.cards) ? props.cards : []
  const map = new Map(source.map((item) => [item?.key, item]))

  return CARD_ORDER.map((key) => {
    const matched = map.get(key) || {}
    return {
      key,
      title: matched.title || DEFAULT_TITLES[key],
      sourceDate: matched.sourceDate || '',
      unusedCapacity: toSafeNumber(matched.unusedCapacity),
      usageRate: toSafeNumber(matched.usageRate),
      totalCapacity: toSafeNumber(matched.totalCapacity),
      usedCapacity: toSafeNumber(matched.usedCapacity),
      empty: Boolean(matched.empty),
      emptyMessage: matched.emptyMessage || ''
    }
  })
})

function toSafeNumber(value) {
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

function formatNumber(value, decimals = 0) {
  return toSafeNumber(value).toLocaleString('zh-CN', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals
  })
}

function formatPercent(value) {
  return `${toSafeNumber(value).toFixed(2)}%`
}
</script>

<style scoped>
.summary-image-shell {
  width: 1560px;
  padding: 20px 24px;
  background: #ffffff;
  color: #303133;
}

.summary-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
  padding: 0 6px;
}

.summary-title {
  font-size: 36px;
  font-weight: 700;
  color: #1f2937;
}

.summary-generated-at {
  font-size: 18px;
  color: #6b7280;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.summary-card {
  border: 1px solid #e5eaf3;
  border-radius: 14px;
  background: #f8fafc;
  padding: 18px;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
}

.summary-card-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.summary-card-title {
  font-size: 28px;
  font-weight: 700;
  color: #111827;
}

.summary-date {
  font-size: 18px;
  color: #6b7280;
  white-space: nowrap;
}

.summary-kpi-grid {
  margin-top: 16px;
}

.kpi-main-unused {
  border-radius: 12px;
  padding: 18px 18px 16px;
  background: #ecf5ff;
  border: 1px solid #d9ecff;
}

.kpi-label {
  font-size: 18px;
  color: #606266;
}

.kpi-value {
  margin-top: 8px;
  font-size: 56px;
  line-height: 1;
  font-weight: 700;
  color: #1f6feb;
}

.kpi-sub-grid {
  margin-top: 16px;
  border: 1px solid #edf1f7;
  border-radius: 12px;
  background: #fff;
}

.kpi-sub-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px;
}

.kpi-sub-item + .kpi-sub-item {
  border-top: 1px dashed #edf1f7;
}

.sub-label {
  font-size: 18px;
  color: #909399;
}

.sub-value {
  font-size: 24px;
  color: #1f2937;
  font-weight: 600;
}

.summary-empty-tip {
  margin-top: 14px;
  font-size: 18px;
  color: #e6a23c;
}
</style>
