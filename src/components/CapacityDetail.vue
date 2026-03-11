<template>
  <div class="capacity-detail">
    <div class="detail-header">
      <h2>{{ warehouseName }} - 库容数据</h2>
      <span v-if="!isTianmenMode && !isWuhanMode && !isHuanggangMode && lastUpdateTime" class="update-time">
        更新时间：{{ lastUpdateTime }}
      </span>
      <div v-else-if="isHuanggangMode" class="header-actions">
        <span class="date-filter-label">日期筛选</span>
        <el-select
          :model-value="huanggangSelectedDate"
          size="small"
          class="date-filter-select"
          placeholder="请选择日期"
          clearable
          filterable
          @change="handleHuanggangDateChange"
        >
          <el-option
            v-for="date in huanggangAvailableDates"
            :key="`huanggang-date-${date}`"
            :label="date"
            :value="date"
          />
        </el-select>
      </div>
      <div v-else-if="isWuhanMode" class="header-actions">
        <span class="date-filter-label">日期筛选</span>
        <el-select
          :model-value="wuhanSelectedDate"
          size="small"
          class="date-filter-select"
          placeholder="请选择日期"
          clearable
          filterable
          @change="handleWuhanDateChange"
        >
          <el-option
            v-for="date in wuhanAvailableDates"
            :key="`wuhan-date-${date}`"
            :label="date"
            :value="date"
          />
        </el-select>
      </div>
      <div v-else-if="isTianmenMode" class="header-actions">
        <span class="date-filter-label">日期筛选</span>
        <el-select
          :model-value="tianmenSelectedDate"
          size="small"
          class="date-filter-select"
          placeholder="请选择日期"
          clearable
          filterable
          @change="handleTianmenDateChange"
        >
          <el-option
            v-for="date in tianmenAvailableDates"
            :key="`tianmen-date-${date}`"
            :label="date"
            :value="date"
          />
        </el-select>
      </div>
    </div>

    <template v-if="isHuanggangMode">
      <el-card class="data-table-card huanggang-raw-table-card">
        <template #header>
          <div class="card-header">
            <span>黄冈飞书原始数据（{{ huanggangRows.length }}）</span>
            <el-button type="primary" text @click="emit('refresh')">
              <el-icon><Refresh /></el-icon>
              刷新
            </el-button>
          </div>
        </template>

        <el-table
          v-if="huanggangRows.length > 0"
          :data="huanggangRows"
          v-loading="loading"
          stripe
          style="width: 100%"
          max-height="580"
          row-key="sourceRecordId"
        >
          <el-table-column
            v-for="column in huanggangColumns"
            :key="`huanggang-column-${column}`"
            :label="column"
            min-width="140"
            show-overflow-tooltip
          >
            <template #default="{ row }">
              {{ formatHuanggangField(row?.fields?.[column]) }}
            </template>
          </el-table-column>
        </el-table>

        <el-empty
          v-else
          :description="huanggangEmptyStateMessage || '所选日期暂无可展示数据'"
        />
      </el-card>

      <WarehousePlanQueryPanel
        :visible="isHuanggangMode"
        warehouse-code="huanggang"
        warehouse-name="黄冈仓"
        :external-refresh-token="wuhanArrivalRefreshToken"
      />
    </template>

    <template v-else-if="isWuhanMode">
      <el-card class="data-table-card wuhan-raw-table-card">
        <template #header>
          <div class="card-header">
            <span>武汉飞书原始数据（{{ wuhanRows.length }}）</span>
            <el-button type="primary" text @click="emit('refresh')">
              <el-icon><Refresh /></el-icon>
              刷新
            </el-button>
          </div>
        </template>

        <el-table
          v-if="wuhanRows.length > 0"
          :data="wuhanRows"
          v-loading="loading"
          stripe
          style="width: 100%"
          max-height="580"
          row-key="sourceRecordId"
        >
          <el-table-column
            v-for="column in wuhanColumns"
            :key="`wuhan-column-${column}`"
            :label="column"
            min-width="140"
            show-overflow-tooltip
          >
            <template #default="{ row }">
              {{ formatWuhanField(row?.fields?.[column]) }}
            </template>
          </el-table-column>
        </el-table>

        <el-empty
          v-else
          :description="wuhanEmptyStateMessage || '所选日期暂无可展示数据'"
        />
      </el-card>

      <WarehousePlanQueryPanel
        :visible="isWuhanMode"
        warehouse-code="wuhan"
        warehouse-name="武汉仓"
        :external-refresh-token="wuhanArrivalRefreshToken"
      />

      <WuhanArrivalQueryPanel
        :visible="isWuhanMode"
        :default-date="wuhanSelectedDate"
        :external-refresh-token="wuhanArrivalRefreshToken"
      />
    </template>

    <template v-else-if="isTianmenMode">
      <el-row :gutter="20" class="stat-cards">
        <el-col :span="12">
          <el-card shadow="hover" class="stat-card">
            <div class="stat-title">剩余库位</div>
            <div class="stat-value">{{ formatNumber(tianmenMetrics?.remainSlot, 2) }}</div>
          </el-card>
        </el-col>
        <el-col :span="12">
          <el-card shadow="hover" class="stat-card">
            <div class="stat-title">已存方数</div>
            <div class="stat-value used">{{ formatNumber(tianmenMetrics?.storedVolume, 2) }}</div>
          </el-card>
        </el-col>
      </el-row>

      <el-empty
        v-if="!tianmenMetrics"
        :description="tianmenEmptyStateMessage || '该日期暂无可展示数据'"
      />

      <WarehousePlanQueryPanel
        :visible="isTianmenMode"
        warehouse-code="tianmen"
        warehouse-name="天门仓"
        :external-refresh-token="wuhanArrivalRefreshToken"
      />
    </template>

    <template v-else>
      <el-card v-if="wmsOverview" class="wms-overview-card">
        <template #header>
          <div class="card-header">
            <span>WMS 概览</span>
            <span class="wms-source">数据来源：Laravel API</span>
          </div>
        </template>

        <div class="wms-overview-layout" :class="{ aggregate: isAggregateMode }">
          <div v-if="isAggregateMode" class="capacity-pie-panel">
            <div class="pie-panel-title">库容分布图</div>
            <div class="pie-grid">
              <div v-for="chart in capacityPieCharts" :key="chart.key" class="pie-card">
                <div class="pie-card-title">{{ chart.title }}</div>
                <div class="pie-ring" :style="{ background: chart.gradient }">
                  <div class="pie-center">
                    <div class="pie-center-label">总库容</div>
                    <div class="pie-center-value">{{ formatNumber(chart.totalCapacity, 2) }}</div>
                  </div>
                </div>
                <div class="pie-legend">
                  <div class="pie-legend-item">
                    <span class="legend-dot" :style="{ backgroundColor: chart.colors.inventory }" />
                    已使用体积：{{ formatNumber(chart.inventoryVolume, 2) }}
                  </div>
                  <div class="pie-legend-item">
                    <span class="legend-dot" :style="{ backgroundColor: chart.colors.remain }" />
                    剩余库容：{{ formatNumber(chart.remainCapacity, 2) }}
                  </div>
                </div>
              </div>
            </div>
          </div>

          <el-row :gutter="16" class="wms-metrics">
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">总库容</div>
                <div class="metric-value">{{ formatNumber(wmsOverview.totalCapacity, 2) }} 立方米</div>
              </div>
            </el-col>
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">已使用体积</div>
                <div class="metric-value">{{ formatNumber(wmsOverview.inventoryVolume, 2) }} 立方米</div>
              </div>
            </el-col>
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">剩余库容</div>
                <div class="metric-value">{{ formatNumber(wmsOverview.remainCapacity, 2) }} 立方米</div>
              </div>
            </el-col>
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">使用率</div>
                <div class="metric-value">{{ formatPercent(wmsOverview.usageRate) }}</div>
              </div>
            </el-col>
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">空库位 / 总库位</div>
                <div class="metric-value">
                  {{ formatNumber(wmsOverview.emptyLocationCount) }} / {{ formatNumber(wmsOverview.totalLocationCount) }}
                </div>
              </div>
            </el-col>
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">补货任务数</div>
                <div class="metric-value">{{ formatNumber(wmsOverview.replenishTaskCount) }}</div>
              </div>
            </el-col>
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">补货件数</div>
                <div class="metric-value">{{ formatNumber(wmsOverview.replenishPieces) }}</div>
              </div>
            </el-col>
            <el-col :xs="12" :sm="8" :md="6">
              <div class="metric-item">
                <div class="metric-label">移库任务数</div>
                <div class="metric-value">{{ formatNumber(wmsOverview.transferTaskCount) }}</div>
              </div>
            </el-col>
          </el-row>
        </div>
      </el-card>

      <el-row :gutter="20" class="stat-cards">
        <el-col :span="6">
          <el-card shadow="hover" class="stat-card">
            <div class="stat-title">计划体积</div>
            <div class="stat-value">{{ formatNumber(summary.totalPlanVolume, 2) }}</div>
            <div class="stat-unit">立方米</div>
          </el-card>
        </el-col>
        <el-col :span="6">
          <el-card shadow="hover" class="stat-card">
            <div class="stat-title">实际体积</div>
            <div class="stat-value used">{{ formatNumber(summary.totalActualVolume, 2) }}</div>
            <div class="stat-unit">立方米</div>
          </el-card>
        </el-col>
        <el-col :span="6">
          <el-card shadow="hover" class="stat-card">
            <div class="stat-title">超收体积</div>
            <div class="stat-value" :class="summary.totalOverReceive >= 0 ? 'over' : 'under'">
              {{ formatNumber(summary.totalOverReceive, 2) }}
            </div>
            <div class="stat-unit">立方米</div>
          </el-card>
        </el-col>
        <el-col :span="6">
          <el-card shadow="hover" class="stat-card">
            <div class="stat-title">商品数量</div>
            <div class="stat-value rate">{{ summary.productCount }}</div>
            <div class="stat-unit">个</div>
          </el-card>
        </el-col>
      </el-row>

      <el-card class="data-table-card">
        <template #header>
          <div class="card-header">
            <span>商品明细（{{ tableData.length }}）</span>
            <el-button type="primary" text @click="emit('refresh')">
              <el-icon><Refresh /></el-icon>
              刷新
            </el-button>
          </div>
        </template>

        <el-table
          :data="tableData"
          v-loading="loading"
          stripe
          style="width: 100%"
          max-height="520"
        >
          <el-table-column prop="productCode" label="商品编码" width="140" fixed />
          <el-table-column prop="department" label="商品部门" width="120" />
          <el-table-column prop="planQuantity" label="计划数量" width="110" align="right">
            <template #default="{ row }">
              {{ formatNumber(row.planQuantity) }}
            </template>
          </el-table-column>
          <el-table-column prop="actualQuantity" label="实际数量" width="110" align="right">
            <template #default="{ row }">
              {{ formatNumber(row.actualQuantity) }}
            </template>
          </el-table-column>
          <el-table-column prop="planVolume" label="计划体积(立方米)" width="150" align="right">
            <template #default="{ row }">
              {{ formatNumber(row.planVolume, 2) }}
            </template>
          </el-table-column>
          <el-table-column prop="actualVolume" label="实际体积(立方米)" width="150" align="right">
            <template #default="{ row }">
              {{ formatNumber(row.actualVolume, 2) }}
            </template>
          </el-table-column>
          <el-table-column prop="overReceive" label="超收体积(立方米)" width="150" align="right">
            <template #default="{ row }">
              <span :class="row.overReceive >= 0 ? 'text-over' : 'text-under'">
                {{ formatNumber(row.overReceive, 2) }}
              </span>
            </template>
          </el-table-column>
          <el-table-column prop="boxQuantity" label="箱含量" width="90" align="right">
            <template #default="{ row }">
              {{ formatNumber(row.boxQuantity) }}
            </template>
          </el-table-column>
          <el-table-column prop="boxVolume" label="箱体积" width="110" align="right">
            <template #default="{ row }">
              {{ formatNumber(row.boxVolume, 6) }}
            </template>
          </el-table-column>
        </el-table>
      </el-card>
    </template>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { Refresh } from '@element-plus/icons-vue'
import WuhanArrivalQueryPanel from './WuhanArrivalQueryPanel.vue'
import WarehousePlanQueryPanel from './WarehousePlanQueryPanel.vue'

const props = defineProps({
  warehouseName: {
    type: String,
    default: '未知仓库'
  },
  tableData: {
    type: Array,
    default: () => []
  },
  summary: {
    type: Object,
    default: () => ({
      totalPlanVolume: 0,
      totalActualVolume: 0,
      totalOverReceive: 0,
      productCount: 0
    })
  },
  wmsOverview: {
    type: Object,
    default: null
  },
  wmsOverviewMap: {
    type: Object,
    default: () => ({})
  },
  isAggregateMode: {
    type: Boolean,
    default: false
  },
  isTianmenMode: {
    type: Boolean,
    default: false
  },
  isHuanggangMode: {
    type: Boolean,
    default: false
  },
  huanggangSelectedDate: {
    type: String,
    default: ''
  },
  huanggangAvailableDates: {
    type: Array,
    default: () => []
  },
  huanggangRows: {
    type: Array,
    default: () => []
  },
  huanggangColumns: {
    type: Array,
    default: () => []
  },
  huanggangEmptyStateMessage: {
    type: String,
    default: ''
  },
  isWuhanMode: {
    type: Boolean,
    default: false
  },
  wuhanSelectedDate: {
    type: String,
    default: ''
  },
  wuhanAvailableDates: {
    type: Array,
    default: () => []
  },
  wuhanRows: {
    type: Array,
    default: () => []
  },
  wuhanColumns: {
    type: Array,
    default: () => []
  },
  wuhanEmptyStateMessage: {
    type: String,
    default: ''
  },
  wuhanArrivalRefreshToken: {
    type: Number,
    default: 0
  },
  tianmenSelectedDate: {
    type: String,
    default: ''
  },
  tianmenAvailableDates: {
    type: Array,
    default: () => []
  },
  tianmenMetrics: {
    type: Object,
    default: null
  },
  tianmenRows: {
    type: Array,
    default: () => []
  },
  tianmenColumns: {
    type: Array,
    default: () => []
  },
  tianmenEmptyStateMessage: {
    type: String,
    default: ''
  },
  loading: {
    type: Boolean,
    default: false
  },
  lastUpdateTime: {
    type: String,
    default: ''
  }
})

const emit = defineEmits(['refresh', 'change-tianmen-date', 'change-wuhan-date', 'change-huanggang-date'])

const CHART_WAREHOUSE_DEFS = [
  { key: 'all', code: 'all_warehouses', title: '四仓总库容' },
  { key: 'shenzhen', code: 'shenzhen', title: '深圳仓' },
  { key: 'wuhan', code: 'wuhan', title: '武汉仓' },
  { key: 'huanggang', code: 'huanggang', title: '黄冈仓' },
  { key: 'tianmen', code: 'tianmen', title: '天门仓' }
]

function toSafeNumber(value) {
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

function clamp(value, min = 0, max = 1) {
  return Math.min(max, Math.max(min, value))
}

function roundTo(value, decimals = 2) {
  const factor = 10 ** decimals
  return Math.round(toSafeNumber(value) * factor) / factor
}

function getChartColors(chartKey) {
  if (chartKey === 'all') {
    return {
      inventory: '#ff8a00',
      remain: '#00a896',
      other: '#6c757d'
    }
  }

  return {
    inventory: '#409eff',
    remain: '#67c23a',
    other: '#e6a23c'
  }
}

function buildAggregateOverview(overviewMap) {
  const merged = {
    totalCapacity: 0,
    inventoryVolume: 0,
    remainCapacity: 0
  }

  ;['shenzhen', 'wuhan', 'huanggang', 'tianmen'].forEach((code) => {
    const row = overviewMap?.[code]
    if (!row) return
    merged.totalCapacity += toSafeNumber(row.totalCapacity)
    merged.inventoryVolume += toSafeNumber(row.inventoryVolume)
    merged.remainCapacity += toSafeNumber(row.remainCapacity)
  })

  return merged
}

function buildPieGradient(totalCapacity, inventoryVolume, remainCapacity, colors) {
  if (totalCapacity <= 0) {
    return 'conic-gradient(#dfe7f2 0deg 360deg)'
  }

  const inventoryRatio = clamp(inventoryVolume / totalCapacity)
  const remainRatio = clamp(remainCapacity / totalCapacity, 0, 1 - inventoryRatio)
  const inventoryDeg = inventoryRatio * 360
  const remainDeg = remainRatio * 360
  const splitDeg = inventoryDeg + remainDeg

  return `conic-gradient(${colors.inventory} 0deg ${inventoryDeg}deg, ${colors.remain} ${inventoryDeg}deg ${splitDeg}deg, ${colors.other} ${splitDeg}deg 360deg)`
}

function buildPieChartItem(def, overviewMap, aggregateOverview) {
  const source = def.key === 'all'
    ? aggregateOverview
    : (overviewMap?.[def.code] || {})

  const totalCapacity = toSafeNumber(source.totalCapacity)
  const inventoryVolume = toSafeNumber(source.inventoryVolume)
  const remainCapacity = toSafeNumber(source.remainCapacity)
  const otherVolume = Math.max(totalCapacity - inventoryVolume - remainCapacity, 0)
  const colors = getChartColors(def.key)

  return {
    key: def.key,
    title: def.title,
    totalCapacity: roundTo(totalCapacity, 2),
    inventoryVolume: roundTo(inventoryVolume, 2),
    remainCapacity: roundTo(remainCapacity, 2),
    otherVolume: roundTo(otherVolume, 2),
    gradient: buildPieGradient(totalCapacity, inventoryVolume, remainCapacity, colors),
    colors
  }
}

const capacityPieCharts = computed(() => {
  const overviewMap = props.wmsOverviewMap || {}
  const aggregateOverview = buildAggregateOverview(overviewMap)
  return CHART_WAREHOUSE_DEFS.map((def) => buildPieChartItem(def, overviewMap, aggregateOverview))
})

function handleTianmenDateChange(value) {
  emit('change-tianmen-date', value || '')
}

function handleWuhanDateChange(value) {
  emit('change-wuhan-date', value || '')
}

function handleHuanggangDateChange(value) {
  emit('change-huanggang-date', value || '')
}

function formatWuhanField(value) {
  if (value === null || value === undefined || value === '') {
    return '-'
  }

  if (Array.isArray(value)) {
    return value.map((item) => formatWuhanField(item)).join(', ')
  }

  if (typeof value === 'object') {
    if (typeof value.text === 'string' && value.text.trim() !== '') {
      return value.text.trim()
    }
    if (typeof value.name === 'string' && value.name.trim() !== '') {
      return value.name.trim()
    }
    if (typeof value.value === 'string' || typeof value.value === 'number') {
      return String(value.value)
    }
    try {
      return JSON.stringify(value)
    } catch (error) {
      return String(value)
    }
  }

  return String(value)
}

function formatHuanggangField(value) {
  return formatWuhanField(value)
}

function formatNumber(num, decimals = 0) {
  if (num === null || num === undefined) return '0'
  const value = Number(num)
  if (!Number.isFinite(value)) return '0'

  if (decimals > 0) {
    return value.toLocaleString('zh-CN', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals
    })
  }

  return value.toLocaleString('zh-CN')
}

function formatPercent(value) {
  const rate = Number(value)
  if (!Number.isFinite(rate)) return '0.00%'
  return `${rate.toFixed(2)}%`
}
</script>

<style scoped>
.capacity-detail {
  padding: 20px;
  background-color: #f5f7fa;
  min-height: 100%;
  box-sizing: border-box;
}

.detail-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  gap: 12px;
}

.detail-header h2 {
  margin: 0;
  font-size: 22px;
  color: #303133;
}

.update-time {
  font-size: 13px;
  color: #909399;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.date-filter-label {
  font-size: 13px;
  color: #606266;
}

.date-filter-select {
  width: 180px;
}

.stat-cards {
  margin-bottom: 20px;
}

.wms-overview-card {
  margin-bottom: 20px;
}

.wms-source {
  font-size: 12px;
  color: #909399;
}

.wms-overview-layout {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.wms-metrics {
  row-gap: 14px;
}

.metric-item {
  background-color: #f8fafc;
  border: 1px solid #edf1f7;
  border-radius: 8px;
  padding: 10px 12px;
}

.metric-label {
  font-size: 12px;
  color: #909399;
  margin-bottom: 6px;
}

.metric-value {
  font-size: 18px;
  font-weight: 600;
  color: #303133;
}

.capacity-pie-panel {
  width: 100%;
}

.pie-panel-title {
  font-size: 13px;
  color: #606266;
  margin-bottom: 10px;
  font-weight: 600;
}

.pie-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
}

.pie-card {
  background-color: #f8fafc;
  border: 1px solid #edf1f7;
  border-radius: 8px;
  padding: 10px;
}

.pie-card-title {
  font-size: 12px;
  color: #606266;
  margin-bottom: 8px;
  font-weight: 600;
}

.pie-ring {
  width: 118px;
  height: 118px;
  margin: 0 auto 8px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.pie-center {
  width: 78px;
  height: 78px;
  border-radius: 50%;
  background-color: #fff;
  border: 1px solid #edf1f7;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.pie-center-label {
  font-size: 10px;
  color: #909399;
  line-height: 1;
}

.pie-center-value {
  margin-top: 4px;
  font-size: 12px;
  font-weight: 700;
  color: #303133;
  line-height: 1.2;
}

.pie-legend {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.pie-legend-item {
  font-size: 11px;
  color: #606266;
  display: flex;
  align-items: center;
  line-height: 1.4;
}

.legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  margin-right: 6px;
  flex-shrink: 0;
}

.stat-card {
  text-align: center;
  padding: 10px 0;
}

.stat-title {
  font-size: 14px;
  color: #909399;
  margin-bottom: 10px;
}

.stat-value {
  font-size: 28px;
  font-weight: bold;
  color: #303133;
  margin-bottom: 5px;
}

.stat-value.used {
  color: #409eff;
}

.stat-value.over {
  color: #f56c6c;
}

.stat-value.under {
  color: #67c23a;
}

.stat-value.rate {
  color: #e6a23c;
}

.stat-unit {
  font-size: 12px;
  color: #c0c4cc;
}

.data-table-card {
  margin-top: 20px;
}

.wuhan-raw-table-card {
  margin-top: 0;
}

.huanggang-raw-table-card {
  margin-top: 0;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.text-over {
  color: #f56c6c;
}

.text-under {
  color: #67c23a;
}

@media (max-width: 1500px) {
  .pie-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .detail-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .pie-grid {
    grid-template-columns: 1fr;
  }
}
</style>
