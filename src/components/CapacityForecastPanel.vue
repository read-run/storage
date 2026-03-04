<template>
  <div class="capacity-forecast-panel" v-loading="loading">
    <el-card shadow="never" class="forecast-shell">
      <template #header>
        <div class="forecast-header">
          <div class="forecast-title">{{ TEXT.title }}</div>
          <div class="forecast-range">{{ rangeLabel }}</div>
        </div>
      </template>

      <div v-if="chartDates.length === 0" class="forecast-empty">
        {{ TEXT.empty }}
      </div>

      <div v-else class="forecast-grid">
        <div
          v-for="warehouse in warehouseCharts"
          :key="`forecast-${warehouse.code}`"
          class="forecast-card"
        >
          <div class="forecast-card-head">
            <div class="forecast-card-title">{{ warehouse.name }}</div>
            <div class="forecast-card-sub">{{ TEXT.yAxisUnit }}</div>
          </div>

          <div class="forecast-chart-body">
            <div class="y-axis-panel">
              <div class="y-axis-title">{{ UNIT }}</div>
              <div class="y-axis-scale">
                <div
                  v-for="tick in warehouse.yTicks"
                  :key="`y-tick-${warehouse.code}-${tick.value}`"
                  class="y-axis-tick"
                  :style="{ top: `${100 - tick.percent}%` }"
                >
                  {{ formatNumber(tick.value) }}
                </div>
              </div>
            </div>

            <div class="chart-panel">
              <div class="line-canvas-wrap">
                <div
                  v-if="futureStartIndex >= 0"
                  class="future-zone"
                  :style="{
                    left: `${futureStartLeftPercent}%`,
                    width: `${futureZoneWidthPercent}%`
                  }"
                />

                <svg
                  class="line-svg"
                  :viewBox="`0 0 ${chartWidth} ${chartHeight}`"
                  preserveAspectRatio="none"
                >
                  <path
                    v-for="(segment, idx) in warehouse.segments"
                    :key="`${warehouse.code}-line-${idx}`"
                    :d="segment"
                    :stroke="warehouse.lineColor"
                    fill="none"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                  <circle
                    v-for="point in warehouse.points"
                    :key="`${warehouse.code}-point-${point.index}`"
                    :cx="point.x"
                    :cy="point.y"
                    r="2.1"
                    :fill="warehouse.lineColor"
                  />
                </svg>

                <div class="fixed-label-layer">
                  <div
                    v-for="label in warehouse.labelPoints"
                    :key="`fixed-label-${warehouse.code}-${label.index}`"
                    class="fixed-label"
                    :class="[label.alignClass]"
                    :style="{ left: `${label.leftPercent}%`, top: `${label.topPx}px` }"
                  >
                    <div class="fixed-label-value">{{ label.valueText }}</div>
                  </div>
                </div>
              </div>

              <div class="x-axis-row">
                <div
                  v-for="(tick, tickIndex) in axisTicks"
                  :key="`tick-${tick.index}`"
                  class="x-axis-label"
                  :class="{
                    start: tickIndex === 0,
                    end: tickIndex === axisTicks.length - 1
                  }"
                  :style="{ left: `${tick.left}%` }"
                >
                  {{ formatDateLabel(tick.date) }}
                </div>
              </div>
              <div class="x-axis-title">{{ TEXT.xAxisTitle }}</div>
            </div>
          </div>

          <div class="forecast-legend">
            <span class="legend-item">
              <span class="legend-dot line" :style="{ backgroundColor: warehouse.lineColor }" />
              {{ TEXT.legendHistory }}
            </span>
            <span class="legend-item">
              <span class="legend-dot future" />
              {{ TEXT.legendFuture }}
            </span>
          </div>
        </div>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  loading: {
    type: Boolean,
    default: false
  },
  forecastData: {
    type: Object,
    default: () => ({})
  }
})

const TEXT = {
  title: '\u5e93\u5bb9\u9884\u6d4b\uff08\u5df2\u4f7f\u7528\u5e93\u5bb9\uff09',
  empty: '\u6682\u65e0\u53ef\u5c55\u793a\u7684\u9884\u6d4b\u6570\u636e',
  yAxisUnit: '\u7eb5\u8f74\u5355\u4f4d\uff1am\u00b3',
  xAxisTitle: '\u65f6\u95f4',
  legendHistory: '\u5386\u53f2\u6298\u7ebf',
  legendFuture: '\u672a\u6765\u7559\u767d'
}

const UNIT = 'm\u00b3'
const CHART_ORDER = ['wuhan', 'huanggang', 'tianmen']
const CHART_WIDTH = 1000
const CHART_HEIGHT = 240
const MIN_POINT_HEIGHT = 4
const BREAKPOINT_VALUE = 50000
const LOWER_BAND_RATIO = 0.2
const UPPER_BAND_RATIO = 0.8
const WUHAN_AXIS_MAX = 65000
const WUHAN_UPPER_STEP = 1000
const LABEL_HEIGHT = 22

const chartDates = computed(() => (
  Array.isArray(props.forecastData?.dates) ? props.forecastData.dates : []
))

const today = computed(() => String(props.forecastData?.today || ''))

const rangeLabel = computed(() => {
  const from = props.forecastData?.from || ''
  const to = props.forecastData?.to || ''
  if (!from || !to) return ''
  return `${from} \u81f3 ${to}`
})

const chartWidth = CHART_WIDTH
const chartHeight = CHART_HEIGHT

const futureStartIndex = computed(() => {
  const t = today.value
  if (!t) return -1
  return chartDates.value.findIndex((date) => String(date) > t)
})

const futureStartLeftPercent = computed(() => {
  const index = futureStartIndex.value
  if (index < 0) return 0
  const denominator = Math.max(chartDates.value.length - 1, 1)
  return (index / denominator) * 100
})

const futureZoneWidthPercent = computed(() => {
  if (futureStartIndex.value < 0) return 0
  return Math.max(100 - futureStartLeftPercent.value, 0)
})

const axisTicks = computed(() => buildHalfMonthAxisTicks(chartDates.value))
const displayPointIndices = computed(() => (
  buildDisplayPointIndices(chartDates.value, today.value, axisTicks.value)
))

const warehouseCharts = computed(() => {
  const source = props.forecastData?.warehouses || {}
  return CHART_ORDER.map((code) => {
    const row = source?.[code] || {}
    const values = Array.isArray(row.values) ? row.values : []
    const alignedValues = chartDates.value.map((_, index) => {
      const value = values[index]
      return value === null || value === undefined ? null : toSafeNumber(value)
    })

    const maxHistoryValue = Math.max(
      ...chartDates.value
        .map((date, index) => (isFutureDate(date) ? null : alignedValues[index]))
        .filter((item) => item !== null)
        .map((item) => toSafeNumber(item)),
      0
    )

    const scaleConfig = buildScale(maxHistoryValue, code)
    const points = buildPoints(alignedValues, scaleConfig)
    const segments = buildLineSegments(points)
    const yTicks = buildYAxisTicks(scaleConfig)
    const labelPoints = buildLabelPoints(alignedValues, scaleConfig, displayPointIndices.value)

    return {
      code,
      name: getDefaultName(code),
      yTicks,
      points,
      segments,
      labelPoints,
      lineColor: getLineColor(code)
    }
  })
})

function getDefaultName(code) {
  if (code === 'wuhan') return '\u6b66\u6c49\u4ed3'
  if (code === 'huanggang') return '\u9ec4\u5188\u4ed3'
  return '\u5929\u95e8\u4ed3'
}

function getLineColor(code) {
  if (code === 'wuhan') return '#409eff'
  if (code === 'huanggang') return '#67c23a'
  return '#e6a23c'
}

function toSafeNumber(value) {
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

function clamp(value, min = 0, max = 1) {
  return Math.min(max, Math.max(min, value))
}

function isFutureDate(date) {
  const d = String(date || '')
  const t = today.value
  if (!d || !t) return false
  return d > t
}

function buildPoints(values, scaleConfig) {
  const points = []
  const denominator = Math.max(chartDates.value.length - 1, 1)

  values.forEach((value, index) => {
    const date = chartDates.value[index]
    if (isFutureDate(date) || value === null) return

    const x = (index / denominator) * chartWidth
    const numericValue = toSafeNumber(value)
    let y = mapValueToY(numericValue, scaleConfig)
    if (numericValue > 0 && y > chartHeight - MIN_POINT_HEIGHT) {
      y = chartHeight - MIN_POINT_HEIGHT
    }
    y = clamp(y, 0, chartHeight)

    points.push({ index, x, y })
  })

  return points
}

function buildScale(maxHistoryValue, warehouseCode) {
  if (warehouseCode === 'wuhan') {
    return {
      mode: 'segmented',
      axisMax: WUHAN_AXIS_MAX,
      breakpoint: BREAKPOINT_VALUE,
      upperStep: WUHAN_UPPER_STEP
    }
  }

  const maxValue = Math.max(0, toSafeNumber(maxHistoryValue))
  if (maxValue <= BREAKPOINT_VALUE) {
    const axisMax = Math.max(1000, roundUp(maxValue, 500))
    return {
      mode: 'linear',
      axisMax,
      breakpoint: BREAKPOINT_VALUE
    }
  }

  const axisMax = Math.max(BREAKPOINT_VALUE + 100, roundUp(maxValue, 100))
  return {
    mode: 'segmented',
    axisMax,
    breakpoint: BREAKPOINT_VALUE
  }
}

function mapValueToY(value, scaleConfig) {
  const numeric = Math.max(0, toSafeNumber(value))
  const axisMax = Math.max(1, toSafeNumber(scaleConfig?.axisMax))

  if (scaleConfig?.mode !== 'segmented') {
    const ratio = clamp(numeric / axisMax, 0, 1)
    return chartHeight - ratio * chartHeight
  }

  const breakpoint = toSafeNumber(scaleConfig?.breakpoint || BREAKPOINT_VALUE)
  if (numeric <= breakpoint) {
    const lowerRatio = clamp(numeric / Math.max(breakpoint, 1), 0, 1)
    return chartHeight - lowerRatio * chartHeight * LOWER_BAND_RATIO
  }

  const upperRange = Math.max(axisMax - breakpoint, 1)
  const upperRatio = clamp((numeric - breakpoint) / upperRange, 0, 1)
  return chartHeight - chartHeight * LOWER_BAND_RATIO - upperRatio * chartHeight * UPPER_BAND_RATIO
}

function buildYAxisTicks(scaleConfig) {
  const axisMax = Math.max(0, toSafeNumber(scaleConfig?.axisMax))
  if (axisMax <= 0) {
    return [{ value: 0, percent: 0 }]
  }

  if (scaleConfig?.mode !== 'segmented') {
    return [
      { value: axisMax, percent: 100 },
      { value: 0, percent: 0 }
    ]
  }

  const ticks = [
    { value: 0, percent: 0 },
    { value: BREAKPOINT_VALUE, percent: LOWER_BAND_RATIO * 100 }
  ]

  const step = Math.max(100, toSafeNumber(scaleConfig?.upperStep || 500))
  const start = BREAKPOINT_VALUE + step
  for (let v = start; v <= axisMax; v += step) {
    const ratio = (v - BREAKPOINT_VALUE) / Math.max(axisMax - BREAKPOINT_VALUE, 1)
    ticks.push({
      value: v,
      percent: LOWER_BAND_RATIO * 100 + ratio * UPPER_BAND_RATIO * 100
    })
  }

  if (ticks[ticks.length - 1].value !== axisMax) {
    ticks.push({ value: axisMax, percent: 100 })
  }
  return ticks
}

function roundUp(value, step) {
  const n = toSafeNumber(value)
  const s = Math.max(1, toSafeNumber(step))
  return Math.ceil(n / s) * s
}

function buildLineSegments(points) {
  if (!Array.isArray(points) || points.length === 0) return []

  const pointMap = new Map(points.map((point) => [point.index, point]))
  const segments = []
  let current = []

  for (let index = 0; index < chartDates.value.length; index += 1) {
    const point = pointMap.get(index)
    if (!point) {
      if (current.length > 1) segments.push(toPath(current))
      current = []
      continue
    }
    current.push(point)
  }

  if (current.length > 1) segments.push(toPath(current))
  return segments
}

function toPath(segment) {
  return segment
    .map((point, idx) => `${idx === 0 ? 'M' : 'L'} ${point.x} ${point.y}`)
    .join(' ')
}

function buildHalfMonthAxisTicks(dates) {
  if (!Array.isArray(dates) || dates.length === 0) return []
  if (dates.length === 1) return [{ index: 0, date: dates[0], left: 0 }]

  const lastIndex = dates.length - 1
  const indices = dates
    .map((date, index) => {
      const parsed = parseDateParts(date)
      if (!parsed) return null
      return parsed.day === 1 || parsed.day === 15 ? index : null
    })
    .filter((index) => index !== null)

  if (indices.length === 0) {
    return [
      { index: 0, date: dates[0], left: 0 },
      { index: lastIndex, date: dates[lastIndex], left: 100 }
    ]
  }

  return indices.map((index) => ({
    index,
    date: dates[index],
    left: (index / lastIndex) * 100
  }))
}

function buildDisplayPointIndices(dates, todayValue, halfMonthTicks) {
  if (!Array.isArray(dates) || dates.length === 0) return []

  const indexSet = new Set()
  const normalizedToday = normalizeDateString(todayValue)

  if (Array.isArray(halfMonthTicks)) {
    halfMonthTicks.forEach((tick) => {
      const idx = Number(tick?.index)
      if (!Number.isInteger(idx)) return
      if (idx < 0 || idx >= dates.length) return
      const date = normalizeDateString(dates[idx])
      if (!date) return
      if (normalizedToday && date > normalizedToday) return
      indexSet.add(idx)
    })
  }

  const tMinusOneDate = getPreviousDateString(normalizedToday)
  if (tMinusOneDate) {
    const tMinusOneIndex = dates.findIndex((date) => normalizeDateString(date) === tMinusOneDate)
    if (tMinusOneIndex >= 0) {
      indexSet.add(tMinusOneIndex)
    }
  }

  return Array.from(indexSet)
    .sort((a, b) => a - b)
}

function buildLabelPoints(values, scaleConfig, indices = []) {
  const denominator = Math.max(chartDates.value.length - 1, 1)
  let previousLeftPercent = null

  return indices
    .map((index, order) => {
      const date = chartDates.value[index]
      if (!date || isFutureDate(date)) return null

      const currentValue = values[index]
      const valueText = formatUsedNumber(currentValue)
      if (!valueText) return null
      const currentY = currentValue === null
        ? chartHeight - MIN_POINT_HEIGHT
        : mapValueToY(currentValue, scaleConfig)
      const leftPercent = (index / denominator) * 100
      let topPx = clamp(
        currentY - (order % 2 === 0 ? 48 : 78),
        4,
        chartHeight - LABEL_HEIGHT - 4
      )

      if (previousLeftPercent !== null && Math.abs(leftPercent - previousLeftPercent) < 8) {
        topPx = clamp(topPx - 16, 4, chartHeight - LABEL_HEIGHT - 4)
      }
      previousLeftPercent = leftPercent

      return {
        index,
        date,
        leftPercent,
        topPx,
        alignClass: getAlignClass(leftPercent),
        valueText
      }
    })
    .filter(Boolean)
}

function getAlignClass(leftPercent) {
  if (leftPercent <= 10) return 'align-left'
  if (leftPercent >= 90) return 'align-right'
  return 'align-center'
}

function formatUsedNumber(value) {
  if (value === null || value === undefined) return ''
  const numeric = Number(value)
  if (!Number.isFinite(numeric)) return ''
  return `${Math.round(numeric).toLocaleString('zh-CN')}`
}

function formatDateLabel(date) {
  const parsed = parseDateParts(date)
  if (!parsed) return String(date || '')
  return `${parsed.month}\u6708${parsed.day}\u65e5`
}

function parseDateParts(date) {
  const normalized = String(date || '')
  const match = normalized.match(/^(\d{4})-(\d{2})-(\d{2})$/)
  if (!match) return null
  return {
    year: Number(match[1]),
    month: Number(match[2]),
    day: Number(match[3])
  }
}

function normalizeDateString(value) {
  if (!value) return ''
  const parsed = parseDateParts(value)
  if (!parsed) return ''
  const month = String(parsed.month).padStart(2, '0')
  const day = String(parsed.day).padStart(2, '0')
  return `${parsed.year}-${month}-${day}`
}

function getPreviousDateString(dateString) {
  const normalized = normalizeDateString(dateString)
  if (!normalized) return ''
  const [year, month, day] = normalized.split('-').map((item) => Number(item))
  const utcDate = new Date(Date.UTC(year, month - 1, day))
  utcDate.setUTCDate(utcDate.getUTCDate() - 1)
  const y = utcDate.getUTCFullYear()
  const m = String(utcDate.getUTCMonth() + 1).padStart(2, '0')
  const d = String(utcDate.getUTCDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

function formatNumber(value) {
  return toSafeNumber(value).toLocaleString('zh-CN')
}
</script>

<style scoped>
.capacity-forecast-panel {
  margin: 0 16px 20px;
}

.forecast-shell {
  border: 1px solid #e5eaf3;
}

.forecast-header {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}

.forecast-title {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
}

.forecast-range {
  font-size: 12px;
  color: #909399;
}

.forecast-empty {
  padding: 24px 0;
  text-align: center;
  color: #909399;
  font-size: 13px;
}

.forecast-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 12px;
  max-width: 100%;
}

.forecast-card {
  border: 1px solid #edf1f7;
  border-radius: 10px;
  background: #f8fafc;
  padding: 10px;
  max-width: 100%;
  overflow: hidden;
}

.forecast-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.forecast-card-title {
  font-size: 14px;
  font-weight: 700;
  color: #303133;
}

.forecast-card-sub {
  font-size: 12px;
  color: #909399;
}

.forecast-chart-body {
  display: flex;
  align-items: stretch;
  gap: 8px;
}

.y-axis-panel {
  width: 38px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding-bottom: 24px;
}

.y-axis-title {
  font-size: 11px;
  color: #909399;
  text-align: center;
}

.y-axis-scale {
  height: 240px;
  position: relative;
  font-size: 10px;
  color: #909399;
}

.y-axis-tick {
  position: absolute;
  left: 0;
  transform: translateY(-50%);
  width: 100%;
  text-align: center;
  line-height: 1;
  white-space: nowrap;
}

.chart-panel {
  flex: 1;
  min-width: 0;
}

.line-canvas-wrap {
  position: relative;
  width: 100%;
}

.future-zone {
  position: absolute;
  top: 0;
  bottom: 0;
  border: 1px dashed #c0c4cc;
  background: repeating-linear-gradient(
    -45deg,
    #f7f9fc,
    #f7f9fc 3px,
    #f0f3f8 3px,
    #f0f3f8 6px
  );
  pointer-events: none;
  z-index: 0;
}

.line-svg {
  width: 100%;
  height: 240px;
  display: block;
  border: 1px solid #e6edf7;
  border-radius: 4px;
  background: linear-gradient(to top, #f1f5fb 1px, transparent 1px);
  background-size: 100% 25%;
  position: relative;
  z-index: 1;
}

.fixed-label-layer {
  position: absolute;
  left: 0;
  top: 0;
  right: 0;
  height: 240px;
  pointer-events: none;
  z-index: 2;
}

.fixed-label {
  position: absolute;
  min-width: 114px;
  padding: 2px 6px;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.86);
  border: 1px solid #dfe6f3;
  color: #606266;
  font-size: 10px;
  line-height: 1.35;
  white-space: nowrap;
}

.fixed-label.align-center {
  transform: translateX(-50%);
}

.fixed-label.align-left {
  transform: translateX(0);
}

.fixed-label.align-right {
  transform: translateX(-100%);
}

.fixed-label-value {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  color: #303133;
}

.x-axis-row {
  position: relative;
  min-height: 18px;
  margin-top: 6px;
}

.x-axis-label {
  position: absolute;
  transform: translateX(-50%);
  font-size: 11px;
  line-height: 1;
  padding: 1px 3px;
  border-radius: 3px;
  background: #fff;
  color: #909399;
  white-space: nowrap;
}

.x-axis-label.start {
  transform: translateX(0);
}

.x-axis-label.end {
  transform: translateX(-100%);
}

.x-axis-title {
  margin-top: 8px;
  font-size: 11px;
  color: #909399;
  text-align: center;
}

.forecast-legend {
  margin-top: 8px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11px;
  color: #909399;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}

.legend-dot.line {
  border-radius: 999px;
}

.legend-dot.future {
  background: #f5f7fa;
  border: 1px dashed #c0c4cc;
}
</style>
