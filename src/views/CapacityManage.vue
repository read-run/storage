
<template>
  <div class="capacity-manage">
    <WarehouseMenu
      :warehouses="displayWarehouses"
      :active-warehouse="currentWarehouse"
      :active-menu-key="activeMenuKey"
      :show-summary-entry="true"
      :show-sync-config-entry="true"
      :view-only="viewOnlyMode"
      @select-warehouse="handleSelectWarehouse"
    />

    <div class="content-area">
      <div v-if="displayWarehouses.length && activeViewMode === 'warehouse'" class="content-toolbar">
        <div class="toolbar-left">
          <div class="warehouse-switcher-title">仓库选项</div>
          <div class="warehouse-switcher-list">
            <el-button
              v-for="warehouse in displayWarehouses"
              :key="`content-warehouse-${warehouse.code}`"
              size="small"
              :type="warehouse.code === currentWarehouse ? 'primary' : 'default'"
              :plain="warehouse.code !== currentWarehouse"
              @click="handleSelectWarehouse(warehouse.code)"
            >
              {{ warehouse.name }}
            </el-button>
          </div>
        </div>
        <div v-if="!viewOnlyMode" class="toolbar-right">
          <el-button
            type="primary"
            size="small"
            :loading="syncingFeishu"
            :disabled="!currentWarehouseFeishuConfigId"
            @click="handleSyncFeishu"
          >
            同步飞书（当前仓）
          </el-button>
          <el-button
            type="primary"
            size="small"
            plain
            :loading="syncingFeishu"
            :disabled="!hasAllFeishuTargets"
            @click="handleSyncFeishuAll"
          >
            同步飞书（全部仓）
          </el-button>
          <el-button
            v-if="isWuhanWarehouse"
            type="warning"
            size="small"
            :loading="syncingArrivalFeishu"
            :disabled="!currentArrivalFeishuConfigId"
            @click="handleSyncArrivalFeishu"
          >
            同步回货/到货
          </el-button>
          <el-button
            type="warning"
            size="small"
            plain
            :loading="syncingArrivalFeishu"
            @click="handleSyncArrivalFeishuAll"
          >
            同步回货计划（全部仓）
          </el-button>
          <el-button
            type="success"
            size="small"
            :loading="syncingWms"
            :disabled="!currentWarehouseWmsConfigId"
            @click="handleSyncWms"
          >
            同步 WMS（当前仓）
          </el-button>
          <el-button
            type="success"
            size="small"
            plain
            :loading="syncingWms"
            :disabled="!hasAllWmsTargets"
            @click="handleSyncWmsAll"
          >
            同步 WMS（全部仓）
          </el-button>
        </div>
      </div>
      <div v-if="!viewOnlyMode && activeViewMode === 'warehouse'" class="current-warehouse-target-panel">
        <div class="target-row">
          <div class="target-item">
            <div class="target-title">{{ currentWarehouseName }}飞书同步目标</div>
            <el-select
              :model-value="currentWarehouseFeishuTargetId"
              size="small"
              style="width: 100%"
              :disabled="!currentWarehouse || currentWarehouseFeishuOptions.length === 0"
              :placeholder="currentWarehouseFeishuOptions.length === 0 ? '当前仓暂无可选配置' : '请选择飞书配置'"
              @change="(val) => handleSelectFeishuConfig({ warehouseCode: currentWarehouse, configId: val })"
            >
              <el-option
                v-for="item in currentWarehouseFeishuOptions"
                :key="`current-feishu-${item.id}`"
                :label="item.name"
                :value="item.id"
              />
            </el-select>
          </div>
          <div class="target-item">
            <div class="target-title">{{ currentWarehouseName }}WMS同步目标</div>
            <el-select
              :model-value="currentWarehouseWmsTargetId"
              size="small"
              style="width: 100%"
              :disabled="!currentWarehouse || currentWarehouseWmsOptions.length === 0"
              :placeholder="currentWarehouseWmsOptions.length === 0 ? '当前仓暂无可选配置' : '请选择WMS配置'"
              @change="(val) => handleSelectWmsConfig({ warehouseCode: currentWarehouse, configId: val })"
            >
              <el-option
                v-for="item in currentWarehouseWmsOptions"
                :key="`current-wms-${item.id}`"
                :label="item.name"
                :value="item.id"
              />
            </el-select>
          </div>
        </div>
      </div>
      <template v-if="activeViewMode === 'summary'">
        <CapacitySummaryPanel
          :cards="summaryCards"
          :loading="summaryLoading"
          :date-map="summaryDateMap"
          :empty-map="summaryEmptyMap"
          @refresh="handleRefresh"
        />
        <CapacityForecastPanel
          :loading="forecastLoading"
          :forecast-data="forecastData"
        />
      </template>
      <SyncConfigManagementPanel
        v-else-if="activeViewMode === 'sync-config'"
        :view-only="viewOnlyMode"
        @updated="handleSyncConfigUpdated"
      />
      <CapacityDetail
        v-else
        :warehouse-name="currentWarehouseName"
        :table-data="capacityData"
        :summary="summary"
        :wms-overview="currentWmsOverview"
        :wms-overview-map="wmsOverviewMap"
        :is-aggregate-mode="false"
        :is-huanggang-mode="isHuanggangWarehouse"
        :huanggang-selected-date="huanggangSelectedDate"
        :huanggang-available-dates="huanggangAvailableDates"
        :huanggang-rows="huanggangRows"
        :huanggang-columns="huanggangColumns"
        :huanggang-empty-state-message="huanggangEmptyStateMessage"
        :is-wuhan-mode="isWuhanWarehouse"
        :wuhan-selected-date="wuhanSelectedDate"
        :wuhan-available-dates="wuhanAvailableDates"
        :wuhan-rows="wuhanRows"
        :wuhan-columns="wuhanColumns"
        :wuhan-empty-state-message="wuhanEmptyStateMessage"
        :wuhan-arrival-refresh-token="wuhanArrivalRefreshToken"
        :is-tianmen-mode="isTianmenWarehouse"
        :tianmen-selected-date="tianmenSelectedDate"
        :tianmen-available-dates="tianmenAvailableDates"
        :tianmen-metrics="tianmenMetrics"
        :tianmen-rows="tianmenRows"
        :tianmen-columns="tianmenColumns"
        :tianmen-empty-state-message="tianmenEmptyStateMessage"
        :loading="loading"
        :last-update-time="lastUpdateTime"
        @refresh="handleRefresh"
        @change-huanggang-date="handleChangeHuanggangDate"
        @change-wuhan-date="handleChangeWuhanDate"
        @change-tianmen-date="handleChangeTianmenDate"
      />
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { ElMessage } from 'element-plus'
import WarehouseMenu from '../components/WarehouseMenu.vue'
import CapacityDetail from '../components/CapacityDetail.vue'
import CapacitySummaryPanel from '../components/CapacitySummaryPanel.vue'
import CapacityForecastPanel from '../components/CapacityForecastPanel.vue'
import SyncConfigManagementPanel from '../components/SyncConfigManagementPanel.vue'
import config from '../config/index.js'
import { syncFeishuData } from '../api/feishu.js'
import {
  activateArrivalFeishuConfig,
  activateFeishuConfig,
  activateWmsConfig,
  createArrivalFeishuConfig,
  createFeishuConfig,
  createWmsConfig,
  getSyncConfigs,
  updateArrivalFeishuConfig
} from '../api/syncConfig.js'
import { syncFeishuArrival } from '../api/wuhanArrival.js'
import {
  getCapacityRecords,
  getCapacityForecast,
  getWarehouses,
  getWmsOverview,
  syncWmsData
} from '../api/wms.js'

const FIXED_WAREHOUSES = [
  { code: 'wuhan', name: '武汉仓' },
  { code: 'huanggang', name: '黄冈仓' },
  { code: 'tianmen', name: '天门仓' },
  { code: 'shenzhen', name: '深圳仓' }
]
const SUMMARY_MENU_KEY = 'capacity-summary'
const SYNC_CONFIG_MENU_KEY = 'sync-config-management'

const warehouseNameMap = Object.fromEntries(
  FIXED_WAREHOUSES.map((item) => [item.code, item.name])
)

const viewOnlyMode = config.viewOnlyMode

const warehouses = ref([])
const currentWarehouse = ref('')
const capacityData = ref([])
const summary = ref({
  totalPlanVolume: 0,
  totalActualVolume: 0,
  totalOverReceive: 0,
  productCount: 0
})
const wmsOverviewMap = ref({})
const loading = ref(false)
const syncingFeishu = ref(false)
const syncingArrivalFeishu = ref(false)
const syncingWms = ref(false)
const lastUpdateTime = ref('')
const wuhanArrivalRefreshToken = ref(0)
const tianmenSelectedDate = ref('')
const tianmenAvailableDates = ref([])
const tianmenMetrics = ref(null)
const tianmenRows = ref([])
const tianmenColumns = ref([])
const tianmenEmptyStateMessage = ref('')
const huanggangSelectedDate = ref('')
const huanggangAvailableDates = ref([])
const huanggangRows = ref([])
const huanggangColumns = ref([])
const huanggangEmptyStateMessage = ref('')
const wuhanSelectedDate = ref('')
const wuhanAvailableDates = ref([])
const wuhanRows = ref([])
const wuhanColumns = ref([])
const wuhanEmptyStateMessage = ref('')

const feishuConfigs = ref([])
const arrivalFeishuConfigs = ref([])
const wmsConfigs = ref([])
const activeFeishuConfigIds = ref({})
const activeArrivalFeishuConfigIds = ref({})
const activeWmsConfigIds = ref({})
const configDialogVisible = ref(false)
const configTab = ref('feishu')
const feishuPageSize = 4
const wmsPageSize = 4
const feishuPage = ref(1)
const wmsPage = ref(1)
const feishuAdvancedOpen = ref(false)
const arrivalFeishuAdvancedOpen = ref(false)
const wmsAdvancedOpen = ref(false)
const detailDrawerVisible = ref(false)
const detailType = ref('feishu')
const detailRow = ref(null)
const activeViewMode = ref('warehouse')
const summaryLoading = ref(false)
const summaryCards = ref([])
const summaryDateMap = ref({
  wuhan: '',
  huanggang: '',
  tianmen: ''
})
const summaryEmptyMap = ref({
  wuhan: false,
  huanggang: false,
  tianmen: false
})
const forecastLoading = ref(false)
const forecastData = ref({
  metric: 'used_capacity',
  from: '',
  to: '',
  today: '',
  futureStartDate: '',
  dates: [],
  warehouses: {}
})

const feishuForm = ref({
  warehouseCode: '',
  baseUrl: 'https://open.feishu.cn',
  appId: '',
  appSecret: '',
  appToken: '',
  tableId: '',
  viewId: '',
  skipSslVerify: false,
  isActive: false
})

const arrivalFeishuForm = ref({
  warehouseCode: 'wuhan',
  baseUrl: 'https://open.feishu.cn',
  appId: '',
  appSecret: '',
  appToken: '',
  tableId: '',
  viewId: '',
  skipSslVerify: false,
  isActive: true
})

const wmsForm = ref({
  warehouseCode: '',
  baseUrl: '',
  apiKey: '',
  appCode: '',
  inventorySummaryPath: '/api/wms/report/location/inventory/get_inventory_summary',
  manualTotalCapacity: null,
  skipSslVerify: false,
  description: '',
  isActive: false
})

const currentWarehouseName = computed(() => {
  const selected = displayWarehouses.value.find((x) => x.code === currentWarehouse.value)
  if (!selected) return '仓库'
  return warehouseNameMap[selected.code] || selected.name || '仓库'
})

const activeMenuKey = computed(() => (
  activeViewMode.value === 'summary'
    ? SUMMARY_MENU_KEY
    : activeViewMode.value === 'sync-config'
      ? SYNC_CONFIG_MENU_KEY
      : currentWarehouse.value
))

const currentWmsOverview = computed(() => {
  return wmsOverviewMap.value[currentWarehouse.value] || null
})

const isTianmenWarehouse = computed(() => currentWarehouse.value === 'tianmen')
const isHuanggangWarehouse = computed(() => currentWarehouse.value === 'huanggang')
const isWuhanWarehouse = computed(() => currentWarehouse.value === 'wuhan')

const displayWarehouses = computed(() => {
  const warehouseMap = new Map(
    (warehouses.value || []).map((item, index) => [String(item?.code || ''), { ...item, id: item?.id || index + 1 }])
  )
  return FIXED_WAREHOUSES.map((item, index) => {
    const matched = warehouseMap.get(item.code)
    return {
      id: matched?.id || index + 1,
      code: item.code,
      name: item.name
    }
  })
})

const displayWarehouseCodes = computed(() => (
  displayWarehouses.value.map((item) => item.code)
))

const pagedFeishuConfigs = computed(() => (
  paginateList(feishuConfigs.value, feishuPage.value, feishuPageSize)
))

const pagedWmsConfigs = computed(() => (
  paginateList(wmsConfigs.value, wmsPage.value, wmsPageSize)
))

const feishuFormName = computed(() => (
  buildFixedConfigName('feishu', feishuForm.value.warehouseCode)
))

const arrivalFeishuFormName = computed(() => (
  buildFixedConfigName('arrival-feishu', arrivalFeishuForm.value.warehouseCode || 'wuhan')
))

const wmsFormName = computed(() => (
  buildFixedConfigName('wms', wmsForm.value.warehouseCode)
))

const currentWarehouseFeishuConfigId = computed(() => (
  getActiveFeishuConfigForWarehouse(currentWarehouse.value)?.id || null
))

const currentWarehouseWmsConfigId = computed(() => (
  getActiveWmsConfigForWarehouse(currentWarehouse.value)?.id || null
))

const currentArrivalFeishuConfig = computed(() => (
  arrivalFeishuConfigs.value.find((item) => item.warehouseCode === 'wuhan') || null
))

const currentArrivalFeishuConfigId = computed(() => (
  activeArrivalFeishuConfigIds.value?.wuhan || currentArrivalFeishuConfig.value?.id || null
))

const hasAllFeishuTargets = computed(() => (
  displayWarehouseCodes.value.every((warehouseCode) => Boolean(getActiveFeishuConfigForWarehouse(warehouseCode)))
))

const hasAllWmsTargets = computed(() => (
  displayWarehouseCodes.value.every((warehouseCode) => Boolean(getActiveWmsConfigForWarehouse(warehouseCode)))
))

const currentWarehouseFeishuOptions = computed(() => (
  feishuConfigs.value.filter((item) => item.warehouseCode === currentWarehouse.value)
))

const currentWarehouseWmsOptions = computed(() => (
  wmsConfigs.value.filter((item) => item.warehouseCode === currentWarehouse.value)
))

const currentWarehouseFeishuTargetId = computed(() => (
  activeFeishuConfigIds.value?.[currentWarehouse.value] || currentWarehouseFeishuConfigId.value || null
))

const currentWarehouseWmsTargetId = computed(() => (
  activeWmsConfigIds.value?.[currentWarehouse.value] || currentWarehouseWmsConfigId.value || null
))

function toSafeNumber(value) {
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

function roundTo(value, decimals = 2) {
  const factor = 10 ** decimals
  return Math.round(toSafeNumber(value) * factor) / factor
}

function getShanghaiDateByOffset(offsetDays = 0) {
  const now = new Date()
  const utcNow = now.getTime() + (now.getTimezoneOffset() * 60000)
  const shanghaiNow = new Date(utcNow + (8 * 60 * 60 * 1000))
  shanghaiNow.setDate(shanghaiNow.getDate() + offsetDays)
  const year = shanghaiNow.getFullYear()
  const month = String(shanghaiNow.getMonth() + 1).padStart(2, '0')
  const day = String(shanghaiNow.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function getShanghaiYesterdayDate() {
  return getShanghaiDateByOffset(-1)
}

function ensureSummaryDateDefaults() {
  const fallback = getShanghaiYesterdayDate()
  if (!wuhanSelectedDate.value) wuhanSelectedDate.value = fallback
  if (!huanggangSelectedDate.value) huanggangSelectedDate.value = fallback
  if (!tianmenSelectedDate.value) tianmenSelectedDate.value = fallback
}

function toNumberSafe(rawValue) {
  if (rawValue === null || rawValue === undefined || rawValue === '') return 0

  if (Array.isArray(rawValue)) {
    if (rawValue.length === 0) return 0
    return toNumberSafe(rawValue[0])
  }

  if (typeof rawValue === 'object') {
    if (typeof rawValue.value === 'number' || typeof rawValue.value === 'string') {
      return toNumberSafe(rawValue.value)
    }
    if (typeof rawValue.text === 'number' || typeof rawValue.text === 'string') {
      return toNumberSafe(rawValue.text)
    }
    if (Array.isArray(rawValue.text_arr) && rawValue.text_arr.length > 0) {
      return toNumberSafe(rawValue.text_arr[0]?.text ?? rawValue.text_arr[0])
    }
    return 0
  }

  if (typeof rawValue === 'string') {
    const normalized = rawValue.replaceAll(',', '').trim()
    const parsed = Number(normalized)
    if (Number.isFinite(parsed)) return parsed
    const cleaned = normalized.replace(/[^\d.-]/g, '')
    if (!cleaned || cleaned === '-' || cleaned === '.' || cleaned === '-.') return 0
    const cleanedParsed = Number(cleaned)
    return Number.isFinite(cleanedParsed) ? cleanedParsed : 0
  }

  const parsed = Number(rawValue)
  return Number.isFinite(parsed) ? parsed : 0
}

function normalizeCapacityMetrics(totalRaw, usedRaw) {
  const used = Math.max(0, toNumberSafe(usedRaw))
  const totalFromSource = Math.max(0, toNumberSafe(totalRaw))
  const total = Math.max(totalFromSource, used)
  const unused = Math.max(total - used, 0)
  return {
    totalCapacity: roundTo(total, 2),
    usedCapacity: roundTo(used, 2),
    unusedCapacity: roundTo(unused, 2)
  }
}

function createSummaryCard(key, title, metric, sourceDate, empty) {
  return {
    key,
    title,
    totalCapacity: metric.totalCapacity,
    usedCapacity: metric.usedCapacity,
    unusedCapacity: metric.unusedCapacity,
    sourceDate: sourceDate || '',
    empty: Boolean(empty)
  }
}

function computeWuhanSummary(payload, fallbackDate) {
  const rows = Array.isArray(payload?.wuhanRows) ? payload.wuhanRows : []
  let totalCapacity = 0
  let usedCapacity = 0
  let hasTotal = false
  let hasUsed = false

  rows.forEach((row) => {
    const fields = row?.fields || {}
    const type = String(pickFieldValue(fields, ['库容类型', '类型', 'capacityType'], '')).trim()
    const volume = toNumberSafe(pickFieldValue(fields, ['方数', '体积', 'volume'], 0))
    if (isTotalCapacityType(type)) {
      totalCapacity += volume
      hasTotal = true
    }
    if (isUsedCapacityType(type)) {
      usedCapacity += volume
      hasUsed = true
    }
  })

  const metric = normalizeCapacityMetrics(totalCapacity, usedCapacity)
  return {
    ...metric,
    sourceDate: payload?.selectedDate || fallbackDate || '',
    hasData: rows.length > 0 && (hasTotal || hasUsed)
  }
}

function computeHuanggangSummary(payload, fallbackDate) {
  const rows = Array.isArray(payload?.huanggangRows) ? payload.huanggangRows : []
  const fields = rows[0]?.fields || {}
  const flatRemain = toNumberSafe(pickFieldValue(fields, ['昨日平库剩余库容'], 0))
  const highRemain = toNumberSafe(pickFieldValue(fields, ['昨日立库剩余库容'], 0))
  const flatUsed = toNumberSafe(pickFieldValue(fields, ['昨日平库已存货库容'], 0))
  const highUsed = toNumberSafe(pickFieldValue(fields, ['昨日立库已存货库容'], 0))
  const usedCapacity = flatUsed + highUsed
  const totalCapacity = flatRemain + highRemain + usedCapacity
  const metric = normalizeCapacityMetrics(totalCapacity, usedCapacity)

  return {
    ...metric,
    sourceDate: payload?.selectedDate || fallbackDate || '',
    hasData: rows.length > 0
  }
}

function pickFieldValue(fields, aliases, fallback = null) {
  const source = fields && typeof fields === 'object' ? fields : {}
  const keys = Array.isArray(aliases) ? aliases : [aliases]
  for (const key of keys) {
    if (Object.prototype.hasOwnProperty.call(source, key)) {
      return source[key]
    }
  }
  return fallback
}

function isTotalCapacityType(type) {
  const value = String(type || '').trim()
  return value === '总库容' || value.toLowerCase() === 'total_capacity'
}

function isUsedCapacityType(type) {
  const value = String(type || '').trim()
  return value === '已使用库容' || value.toLowerCase() === 'used_capacity'
}

function computeTianmenSummary(payload, fallbackDate) {
  const metrics = payload?.tianmenMetrics || null
  const usedCapacity = toNumberSafe(metrics?.storedVolume)
  const unusedCapacity = toNumberSafe(metrics?.remainSlot)
  const totalCapacity = usedCapacity + unusedCapacity
  const metric = normalizeCapacityMetrics(totalCapacity, usedCapacity)

  return {
    ...metric,
    sourceDate: payload?.selectedDate || fallbackDate || '',
    hasData: Boolean(metrics)
  }
}

function paginateList(source, currentPage, pageSize) {
  const list = Array.isArray(source) ? source : []
  const page = Math.max(1, Number(currentPage) || 1)
  const start = (page - 1) * pageSize
  return list.slice(start, start + pageSize)
}

function clampPage(pageRef, total, pageSize) {
  const maxPage = Math.max(1, Math.ceil((Number(total) || 0) / pageSize))
  if (pageRef.value > maxPage) pageRef.value = maxPage
  if (pageRef.value < 1) pageRef.value = 1
}

function syncConfigPages() {
  clampPage(feishuPage, feishuConfigs.value.length, feishuPageSize)
  clampPage(wmsPage, wmsConfigs.value.length, wmsPageSize)
}

function maskSensitive(value) {
  if (!value) return '-'
  const normalized = String(value).trim()
  if (!normalized) return '-'
  if (normalized.length <= 6) return '*'.repeat(normalized.length)
  return `${normalized.slice(0, 3)}***${normalized.slice(-2)}`
}

function openDetailDrawer(type, row) {
  detailType.value = type
  detailRow.value = row || null
  detailDrawerVisible.value = true
}

function handleConfigDialogClosed() {
  detailDrawerVisible.value = false
  detailRow.value = null
}

function getDefaultWmsWarehouseCode() {
  if (currentWarehouse.value) {
    return currentWarehouse.value
  }
  return displayWarehouses.value[0]?.code || ''
}

function getDefaultFeishuWarehouseCode() {
  if (currentWarehouse.value) {
    return currentWarehouse.value
  }
  return displayWarehouses.value[0]?.code || ''
}

function getWarehouseLabel(warehouseCode) {
  if (!warehouseCode) return '未指定'
  return warehouseNameMap[warehouseCode]
    || displayWarehouses.value.find((item) => item.code === warehouseCode)?.name
    || warehouses.value.find((item) => item.code === warehouseCode)?.name
    || warehouseCode
}

function buildFixedConfigName(type, warehouseCode) {
  if (!warehouseCode) return ''
  const warehouseLabel = getWarehouseLabel(warehouseCode)
  const suffix = type === 'feishu'
    ? '飞书'
    : type === 'arrival-feishu'
      ? '回货到货飞书'
      : 'WMS'
  return `${warehouseLabel}-${suffix}`
}

function formatFeishuConfigDisplayName(config) {
  const configName = config.name || '飞书'
  if (!config.warehouseCode) return configName
  return `${getWarehouseLabel(config.warehouseCode)} - ${configName}`
}

function formatWmsConfigDisplayName(config) {
  const configName = config.name || 'WMS'
  if (!config.warehouseCode) return configName
  return `${getWarehouseLabel(config.warehouseCode)} - ${configName}`
}

function buildActiveConfigMap(configs) {
  const map = {}
  ;(configs || []).forEach((item) => {
    if (!item?.warehouseCode || !item?.id) return
    if (item.isActive && !map[item.warehouseCode]) {
      map[item.warehouseCode] = item.id
    }
  })

  ;(configs || []).forEach((item) => {
    if (!item?.warehouseCode || !item?.id) return
    if (!map[item.warehouseCode]) {
      map[item.warehouseCode] = item.id
    }
  })

  return map
}

function getActiveFeishuConfigForWarehouse(warehouseCode) {
  if (!warehouseCode) {
    return null
  }

  const activeId = activeFeishuConfigIds.value?.[warehouseCode]
  if (activeId) {
    const matchedById = feishuConfigs.value.find(
      (item) => item.id === activeId && item.warehouseCode === warehouseCode
    )
    if (matchedById) return matchedById
  }

  return feishuConfigs.value.find(
    (item) => item.warehouseCode === warehouseCode && item.isActive
  ) || feishuConfigs.value.find(
    (item) => item.warehouseCode === warehouseCode
  ) || null
}

function getActiveWmsConfigForWarehouse(warehouseCode) {
  if (!warehouseCode) {
    return null
  }

  const activeId = activeWmsConfigIds.value?.[warehouseCode]
  if (activeId) {
    const matchedById = wmsConfigs.value.find(
      (item) => item.id === activeId && item.warehouseCode === warehouseCode
    )
    if (matchedById) return matchedById
  }

  return wmsConfigs.value.find(
    (item) => item.warehouseCode === warehouseCode && item.isActive
  ) || wmsConfigs.value.find(
    (item) => item.warehouseCode === warehouseCode
  ) || null
}

function getActiveArrivalFeishuConfigForWarehouse(warehouseCode) {
  if (!warehouseCode) {
    return null
  }

  const activeId = activeArrivalFeishuConfigIds.value?.[warehouseCode]
  if (activeId) {
    const matchedById = arrivalFeishuConfigs.value.find(
      (item) => item.id === activeId && item.warehouseCode === warehouseCode
    )
    if (matchedById) return matchedById
  }

  return arrivalFeishuConfigs.value.find(
    (item) => item.warehouseCode === warehouseCode && item.isActive
  ) || arrivalFeishuConfigs.value.find(
    (item) => item.warehouseCode === warehouseCode
  ) || null
}

function refreshActiveConfigIdsForCurrentWarehouse() {
  if (!currentWarehouse.value) {
    return
  }

  const feishuActive = getActiveFeishuConfigForWarehouse(currentWarehouse.value)
  if (feishuActive) {
    activeFeishuConfigIds.value = {
      ...activeFeishuConfigIds.value,
      [currentWarehouse.value]: feishuActive.id
    }
  }

  const wmsActive = getActiveWmsConfigForWarehouse(currentWarehouse.value)
  if (wmsActive) {
    activeWmsConfigIds.value = {
      ...activeWmsConfigIds.value,
      [currentWarehouse.value]: wmsActive.id
    }
  }

  if (currentWarehouse.value === 'wuhan') {
    const arrivalActive = getActiveArrivalFeishuConfigForWarehouse('wuhan')
    if (arrivalActive) {
      activeArrivalFeishuConfigIds.value = {
        ...activeArrivalFeishuConfigIds.value,
        wuhan: arrivalActive.id
      }
    }
  }
}

function resetFeishuForm() {
  feishuAdvancedOpen.value = false
  feishuForm.value = {
    warehouseCode: getDefaultFeishuWarehouseCode(),
    baseUrl: 'https://open.feishu.cn',
    appId: '',
    appSecret: '',
    appToken: '',
    tableId: '',
    viewId: '',
    skipSslVerify: false,
    isActive: false
  }
}

function resetArrivalFeishuForm() {
  arrivalFeishuAdvancedOpen.value = false
  const currentConfig = getActiveArrivalFeishuConfigForWarehouse('wuhan')
  arrivalFeishuForm.value = {
    warehouseCode: 'wuhan',
    baseUrl: currentConfig?.baseUrl || 'https://open.feishu.cn',
    appId: currentConfig?.appId || '',
    appSecret: currentConfig?.appSecret || '',
    appToken: currentConfig?.appToken || '',
    tableId: currentConfig?.tableId || '',
    viewId: currentConfig?.viewId || '',
    skipSslVerify: !!currentConfig?.skipSslVerify,
    isActive: true
  }
}

function resetWmsForm() {
  wmsAdvancedOpen.value = false
  wmsForm.value = {
    warehouseCode: getDefaultWmsWarehouseCode(),
    baseUrl: '',
    apiKey: '',
    appCode: '',
    inventorySummaryPath: '/api/wms/report/location/inventory/get_inventory_summary',
    manualTotalCapacity: null,
    skipSslVerify: false,
    description: '',
    isActive: false
  }
}

function buildSummaryByItems(items) {
  return {
    totalPlanVolume: roundTo(items.reduce((sum, item) => sum + toSafeNumber(item.planVolume), 0), 2),
    totalActualVolume: roundTo(items.reduce((sum, item) => sum + toSafeNumber(item.actualVolume), 0), 2),
    totalOverReceive: roundTo(items.reduce((sum, item) => sum + toSafeNumber(item.overReceive), 0), 2),
    productCount: items.length
  }
}

async function loadWarehouses() {
  let list = []
  try {
    list = await getWarehouses()
  } catch (error) {
    console.warn('获取仓库列表失败，使用固定仓库列表', error)
    list = []
  }

  warehouses.value = (list || [])
    .filter((item) => item && item.code)
    .map((item, index) => {
      const code = String(item.code)
      return {
        id: item.id || index + 1,
        code,
        name: item.name || warehouseNameMap[code] || code
      }
    })

  const hasCurrentWarehouse = displayWarehouses.value.some((item) => item.code === currentWarehouse.value)
  if (!currentWarehouse.value || !hasCurrentWarehouse) {
    currentWarehouse.value = displayWarehouses.value[0]?.code || ''
  }
}

async function loadSyncConfigData() {
  const payload = await getSyncConfigs()
  const capacityFeishuConfigs = payload.capacityFeishuConfigs || payload.feishuConfigs || []
  const returnPlanFeishuConfigs = payload.returnPlanFeishuConfigs || payload.arrivalFeishuConfigs || []
  const capacityWmsConfigs = payload.capacityWmsConfigs || payload.wmsConfigs || []
  const activeConfigIds = payload.activeConfigIds || {}

  feishuConfigs.value = capacityFeishuConfigs.map((item) => ({
    ...item,
    displayName: formatFeishuConfigDisplayName(item)
  }))
  arrivalFeishuConfigs.value = returnPlanFeishuConfigs.map((item) => ({
    ...item,
    displayName: formatFeishuConfigDisplayName(item)
  }))
  wmsConfigs.value = capacityWmsConfigs.map((item) => ({
    ...item,
    displayName: formatWmsConfigDisplayName(item)
  }))
  activeFeishuConfigIds.value = activeConfigIds['capacity-feishu'] || payload.activeFeishuConfigIds || buildActiveConfigMap(feishuConfigs.value)
  activeArrivalFeishuConfigIds.value = activeConfigIds['return-plan-feishu'] || payload.activeArrivalFeishuConfigIds || buildActiveConfigMap(arrivalFeishuConfigs.value)
  activeWmsConfigIds.value = activeConfigIds['capacity-wms'] || payload.activeWmsConfigIds || buildActiveConfigMap(wmsConfigs.value)
  syncConfigPages()
  if (detailDrawerVisible.value && detailRow.value) {
    const source = detailType.value === 'feishu' ? feishuConfigs.value : wmsConfigs.value
    const latest = source.find((item) => item.id === detailRow.value?.id)
    detailRow.value = latest || null
    if (!latest) detailDrawerVisible.value = false
  }
  refreshActiveConfigIdsForCurrentWarehouse()
  resetArrivalFeishuForm()
}

async function loadCapacity(warehouseCode) {
  if (!warehouseCode) return

  if (warehouseCode === 'huanggang' && !huanggangSelectedDate.value) {
    huanggangSelectedDate.value = getShanghaiYesterdayDate()
  }

  if (warehouseCode === 'wuhan' && !wuhanSelectedDate.value) {
    wuhanSelectedDate.value = getShanghaiYesterdayDate()
  }

  if (warehouseCode === 'tianmen' && !tianmenSelectedDate.value) {
    tianmenSelectedDate.value = getShanghaiYesterdayDate()
  }

  const payload = await getCapacityRecords(
    warehouseCode,
    warehouseCode === 'huanggang'
      ? huanggangSelectedDate.value
      : warehouseCode === 'wuhan'
      ? wuhanSelectedDate.value
      : warehouseCode === 'tianmen'
        ? tianmenSelectedDate.value
        : undefined
  )
  const items = payload?.items || []
  capacityData.value = items
  summary.value = payload?.summary || buildSummaryByItems(items)

  if (warehouseCode === 'huanggang') {
    huanggangAvailableDates.value = Array.isArray(payload?.availableDates) ? payload.availableDates : []
    huanggangRows.value = Array.isArray(payload?.huanggangRows) ? payload.huanggangRows : []
    huanggangColumns.value = Array.isArray(payload?.huanggangColumns) ? payload.huanggangColumns : []
    huanggangEmptyStateMessage.value = payload?.emptyStateMessage || ''
    const selectedDate = payload?.selectedDate || huanggangSelectedDate.value
    if (selectedDate) {
      huanggangSelectedDate.value = selectedDate
    }
  } else {
    huanggangAvailableDates.value = []
    huanggangRows.value = []
    huanggangColumns.value = []
    huanggangEmptyStateMessage.value = ''
  }

  if (warehouseCode === 'wuhan') {
    wuhanAvailableDates.value = Array.isArray(payload?.availableDates) ? payload.availableDates : []
    wuhanRows.value = Array.isArray(payload?.wuhanRows) ? payload.wuhanRows : []
    wuhanColumns.value = Array.isArray(payload?.wuhanColumns) ? payload.wuhanColumns : []
    wuhanEmptyStateMessage.value = payload?.emptyStateMessage || ''
    const selectedDate = payload?.selectedDate || wuhanSelectedDate.value
    if (selectedDate) {
      wuhanSelectedDate.value = selectedDate
    }
  } else {
    wuhanAvailableDates.value = []
    wuhanRows.value = []
    wuhanColumns.value = []
    wuhanEmptyStateMessage.value = ''
  }

  if (warehouseCode === 'tianmen') {
    tianmenAvailableDates.value = Array.isArray(payload?.availableDates) ? payload.availableDates : []
    tianmenMetrics.value = payload?.tianmenMetrics || null
    tianmenRows.value = Array.isArray(payload?.tianmenRows) ? payload.tianmenRows : []
    tianmenColumns.value = Array.isArray(payload?.tianmenColumns) ? payload.tianmenColumns : []
    tianmenEmptyStateMessage.value = payload?.emptyStateMessage || ''
    const selectedDate = payload?.selectedDate || tianmenSelectedDate.value
    if (selectedDate) {
      tianmenSelectedDate.value = selectedDate
    }
  } else {
    tianmenAvailableDates.value = []
    tianmenMetrics.value = null
    tianmenRows.value = []
    tianmenColumns.value = []
    tianmenEmptyStateMessage.value = ''
  }
}

async function loadSummaryData() {
  ensureSummaryDateDefaults()
  summaryLoading.value = true
  try {
    const [wuhanPayload, huanggangPayload, tianmenPayload] = await Promise.all([
      getCapacityRecords('wuhan', wuhanSelectedDate.value),
      getCapacityRecords('huanggang', huanggangSelectedDate.value),
      getCapacityRecords('tianmen', tianmenSelectedDate.value)
    ])

    const wuhanMetric = computeWuhanSummary(wuhanPayload, wuhanSelectedDate.value)
    const huanggangMetric = computeHuanggangSummary(huanggangPayload, huanggangSelectedDate.value)
    const tianmenMetric = computeTianmenSummary(tianmenPayload, tianmenSelectedDate.value)

    wuhanSelectedDate.value = wuhanMetric.sourceDate || wuhanSelectedDate.value
    huanggangSelectedDate.value = huanggangMetric.sourceDate || huanggangSelectedDate.value
    tianmenSelectedDate.value = tianmenMetric.sourceDate || tianmenSelectedDate.value

    summaryCards.value = [
      createSummaryCard('wuhan', '武汉仓库容数据', wuhanMetric, wuhanMetric.sourceDate, !wuhanMetric.hasData),
      createSummaryCard('huanggang', '黄冈仓库容数据', huanggangMetric, huanggangMetric.sourceDate, !huanggangMetric.hasData),
      createSummaryCard('tianmen', '天门仓库容数据', tianmenMetric, tianmenMetric.sourceDate, !tianmenMetric.hasData)
    ]

    summaryDateMap.value = {
      wuhan: wuhanMetric.sourceDate || '',
      huanggang: huanggangMetric.sourceDate || '',
      tianmen: tianmenMetric.sourceDate || ''
    }

    summaryEmptyMap.value = {
      wuhan: !wuhanMetric.hasData,
      huanggang: !huanggangMetric.hasData,
      tianmen: !tianmenMetric.hasData
    }
  } finally {
    summaryLoading.value = false
  }
}

async function loadCapacityForecast() {
  forecastLoading.value = true
  try {
    const payload = await getCapacityForecast({
      metric: 'used_capacity',
      from: getShanghaiDateByOffset(-30),
      to: getShanghaiDateByOffset(60)
    })
    forecastData.value = payload || {
      metric: 'used_capacity',
      from: '',
      to: '',
      today: '',
      futureStartDate: '',
      dates: [],
      warehouses: {}
    }
  } finally {
    forecastLoading.value = false
  }
}

async function loadWmsOverviewMap() {
  wmsOverviewMap.value = await getWmsOverview()
}

async function initialize() {
  loading.value = true
  try {
    await loadWarehouses()
    await loadSyncConfigData()

    await Promise.all([
      loadCapacity(currentWarehouse.value),
      loadWmsOverviewMap()
    ])

    lastUpdateTime.value = new Date().toLocaleString('zh-CN')
  } catch (error) {
    console.error('鍒濆鍖栧け璐?', error)
    ElMessage.error(error.message || '初始化失败')
  } finally {
    loading.value = false
  }
}

async function handleSelectWarehouse(menuKey) {
  if (menuKey === SUMMARY_MENU_KEY) {
    if (activeViewMode.value === 'summary') return
    activeViewMode.value = 'summary'
    try {
      await Promise.all([
        loadSummaryData(),
        loadCapacityForecast()
      ])
    } catch (error) {
      console.error('加载库容汇总失败:', error)
      ElMessage.error(error.message || '加载库容汇总失败')
    }
    return
  }

  if (menuKey === SYNC_CONFIG_MENU_KEY) {
    if (activeViewMode.value === 'sync-config') return
    activeViewMode.value = 'sync-config'
    try {
      await loadSyncConfigData()
    } catch (error) {
      console.error('加载同步配置失败:', error)
      ElMessage.error(error.message || '加载同步配置失败')
    }
    return
  }

  if (menuKey === currentWarehouse.value && activeViewMode.value === 'warehouse') return
  currentWarehouse.value = menuKey
  activeViewMode.value = 'warehouse'
  if (menuKey === 'huanggang' && !huanggangSelectedDate.value) {
    huanggangSelectedDate.value = getShanghaiYesterdayDate()
  }
  if (menuKey === 'tianmen' && !tianmenSelectedDate.value) {
    tianmenSelectedDate.value = getShanghaiYesterdayDate()
  }
  if (menuKey === 'wuhan' && !wuhanSelectedDate.value) {
    wuhanSelectedDate.value = getShanghaiYesterdayDate()
  }
  refreshActiveConfigIdsForCurrentWarehouse()

  loading.value = true
  try {
    await loadCapacity(menuKey)
  } catch (error) {
    console.error('切换仓库失败:', error)
    ElMessage.error(error.message || '切换仓库失败')
  } finally {
    loading.value = false
  }
}

async function handleChangeTianmenDate(date) {
  if (!isTianmenWarehouse.value) return
  tianmenSelectedDate.value = date || ''
  loading.value = true
  try {
    await loadCapacity(currentWarehouse.value)
  } catch (error) {
    console.error('切换天门日期失败:', error)
    ElMessage.error(error.message || '切换日期失败')
  } finally {
    loading.value = false
  }
}

async function handleChangeWuhanDate(date) {
  if (!isWuhanWarehouse.value) return
  wuhanSelectedDate.value = date || ''
  loading.value = true
  try {
    await loadCapacity(currentWarehouse.value)
  } catch (error) {
    console.error('切换武汉日期失败:', error)
    ElMessage.error(error.message || '切换日期失败')
  } finally {
    loading.value = false
  }
}

async function handleChangeHuanggangDate(date) {
  if (!isHuanggangWarehouse.value) return
  huanggangSelectedDate.value = date || ''
  loading.value = true
  try {
    await loadCapacity(currentWarehouse.value)
  } catch (error) {
    console.error('切换黄冈日期失败:', error)
    ElMessage.error(error.message || '切换日期失败')
  } finally {
    loading.value = false
  }
}

async function handleSyncConfigUpdated() {
  try {
    await loadSyncConfigData()
    refreshActiveConfigIdsForCurrentWarehouse()
  } catch (error) {
    console.error('刷新同步配置失败:', error)
  }
}

async function handleSelectFeishuConfig(selection) {
  const warehouseCode = selection?.warehouseCode || currentWarehouse.value
  const configId = selection?.configId ?? selection
  if (!configId) return
  try {
    await activateFeishuConfig(configId, warehouseCode)
    await loadSyncConfigData()
    activeFeishuConfigIds.value = {
      ...activeFeishuConfigIds.value,
      [warehouseCode]: configId
    }
    ElMessage.success('飞书同步目标已切换')
  } catch (error) {
    ElMessage.error(error.message || '切换飞书配置失败')
  }
}

async function handleSelectWmsConfig(selection) {
  const warehouseCode = selection?.warehouseCode || currentWarehouse.value
  const configId = selection?.configId ?? selection
  if (!configId) return
  try {
    await activateWmsConfig(configId, warehouseCode)
    await loadSyncConfigData()
    activeWmsConfigIds.value = {
      ...activeWmsConfigIds.value,
      [warehouseCode]: configId
    }
    ElMessage.success('WMS 同步目标已切换')
  } catch (error) {
    ElMessage.error(error.message || '切换WMS配置失败')
  }
}

async function handleSyncFeishu() {
  if (viewOnlyMode) {
    ElMessage.info('查看版不支持同步操作')
    return
  }

  if (!currentWarehouse.value) return
  const targetConfig = getActiveFeishuConfigForWarehouse(currentWarehouse.value)
  if (!targetConfig) {
    ElMessage.warning('请先为当前仓设置飞书生效配置')
    return
  }

  loading.value = true
  syncingFeishu.value = true
  try {
    const result = await syncFeishuData(currentWarehouse.value, targetConfig.id)
    if (!result.success) {
      ElMessage.error(`同步失败：${result.error}`)
      return
    }

    await loadCapacity(currentWarehouse.value)
    lastUpdateTime.value = result.syncTime
    await loadSyncConfigData()
    ElMessage.success(`${getWarehouseLabel(currentWarehouse.value)}飞书同步成功`)
  } catch (error) {
    console.error('飞书同步失败:', error)
    ElMessage.error(error.message || '飞书同步失败')
  } finally {
    loading.value = false
    syncingFeishu.value = false
  }
}

async function handleSyncArrivalFeishu() {
  if (viewOnlyMode) {
    ElMessage.info('查看版不支持同步操作')
    return
  }
  if (!isWuhanWarehouse.value) {
    ElMessage.warning('仅武汉仓支持该同步')
    return
  }

  const targetConfig = getActiveArrivalFeishuConfigForWarehouse('wuhan')
  if (!targetConfig) {
    ElMessage.warning('请先配置武汉仓回货/到货飞书配置')
    return
  }

  syncingArrivalFeishu.value = true
  try {
    const result = await syncFeishuArrival({
      arrival_feishu_config_id: targetConfig.id,
      warehouse_code: 'wuhan',
      sync_scope: 'current'
    })
    if (!result.success) {
      ElMessage.error(`同步失败：${result.error}`)
      return
    }

    await loadSyncConfigData()
    wuhanArrivalRefreshToken.value += 1
    lastUpdateTime.value = result.syncTime || new Date().toLocaleString('zh-CN')
    ElMessage.success('武汉仓回货计划同步成功')
  } catch (error) {
    console.error('回货/到货同步失败:', error)
    ElMessage.error(error.message || '回货/到货同步失败')
  } finally {
    syncingArrivalFeishu.value = false
  }
}

async function handleSyncArrivalFeishuAll() {
  if (viewOnlyMode) {
    ElMessage.info('查看版不支持同步操作')
    return
  }

  syncingArrivalFeishu.value = true
  try {
    const result = await syncFeishuArrival({
      sync_scope: 'all'
    })
    if (!result.success) {
      ElMessage.error(`同步失败：${result.error}`)
      return
    }

    await loadSyncConfigData()
    wuhanArrivalRefreshToken.value += 1
    lastUpdateTime.value = result.syncTime || new Date().toLocaleString('zh-CN')

    const perWarehouse = result.meta?.perWarehouse || {}
    const failedWarehouses = Array.isArray(result.meta?.failedWarehouses) ? result.meta.failedWarehouses : []
    const successCount = Object.keys(perWarehouse).length
    const inheritedWarehouses = Object.values(perWarehouse)
      .map((item) => ({
        code: item?.warehouse?.code || '',
        source: item?.configSourceWarehouse || item?.configUsed?.sourceWarehouseCode || ''
      }))
      .filter((item) => item.code && item.source === 'wuhan' && item.code !== 'wuhan')
      .map((item) => getWarehouseLabel(item.code))

    if (failedWarehouses.length === 0) {
      const inheritedHint = inheritedWarehouses.length > 0
        ? `（${inheritedWarehouses.join('、')}已继承武汉配置）`
        : ''
      ElMessage.success(`回货计划已同步：${successCount} 个仓${inheritedHint}`)
      return
    }

    const failedText = failedWarehouses
      .map((item) => `${getWarehouseLabel(item.warehouseCode)}: ${item.reason || item.reasonCode || '未知错误'}`)
      .join('；')
    const inheritedHint = inheritedWarehouses.length > 0
      ? `；继承武汉配置：${inheritedWarehouses.join('、')}`
      : ''
    ElMessage.warning(`回货计划部分同步成功（成功 ${successCount}，失败：${failedText}${inheritedHint}）`)
  } catch (error) {
    console.error('回货计划批量同步失败:', error)
    ElMessage.error(error.message || '回货计划批量同步失败')
  } finally {
    syncingArrivalFeishu.value = false
  }
}

async function handleSyncFeishuAll() {
  if (viewOnlyMode) {
    ElMessage.info('查看版不支持同步操作')
    return
  }

  loading.value = true
  syncingFeishu.value = true
  try {
    const warehouseCodes = displayWarehouseCodes.value
    if (warehouseCodes.length === 0) {
      ElMessage.warning('暂无可同步仓库')
      return
    }

    let latestSyncTime = ''
    for (const warehouseCode of warehouseCodes) {
      const targetConfig = getActiveFeishuConfigForWarehouse(warehouseCode)
      if (!targetConfig) {
        ElMessage.error(`${getWarehouseLabel(warehouseCode)}未设置飞书生效配置，批量中止`)
        return
      }

      const result = await syncFeishuData(warehouseCode, targetConfig.id)
      if (!result.success) {
        ElMessage.error(`${getWarehouseLabel(warehouseCode)}同步失败，批量中止：${result.error}`)
        return
      }
      latestSyncTime = result.syncTime || latestSyncTime
    }

    await Promise.all([
      loadCapacity(currentWarehouse.value),
      loadSyncConfigData()
    ])
    lastUpdateTime.value = latestSyncTime || new Date().toLocaleString('zh-CN')
    ElMessage.success('四仓飞书同步成功')
  } catch (error) {
    console.error('飞书批量同步失败:', error)
    ElMessage.error(error.message || '飞书批量同步失败')
  } finally {
    loading.value = false
    syncingFeishu.value = false
  }
}

async function handleSyncWms() {
  if (viewOnlyMode) {
    ElMessage.info('查看版不支持同步操作')
    return
  }

  const currentWarehouseWmsConfig = getActiveWmsConfigForWarehouse(currentWarehouse.value)
  if (!currentWarehouseWmsConfig) {
    ElMessage.warning('请先为当前仓设置生效的 WMS 配置')
    return
  }

  loading.value = true
  syncingWms.value = true
  try {
    const result = await syncWmsData(currentWarehouseWmsConfig.id)
    if (!result.success) {
      ElMessage.error(`同步失败：${result.error}`)
      return
    }

    wmsOverviewMap.value = result.data?.overviewByWarehouse || {}
    lastUpdateTime.value = result.syncTime
    await loadSyncConfigData()
    ElMessage.success(`${getWarehouseLabel(currentWarehouse.value)}WMS 同步成功`)
  } catch (error) {
    console.error('WMS 同步失败:', error)
    ElMessage.error(error.message || 'WMS 同步失败')
  } finally {
    loading.value = false
    syncingWms.value = false
  }
}

async function handleRefresh() {
  if (activeViewMode.value === 'summary') {
    try {
      await Promise.all([
        loadSummaryData(),
        loadCapacityForecast()
      ])
      lastUpdateTime.value = new Date().toLocaleString('zh-CN')
      ElMessage.success('库容汇总刷新成功')
    } catch (error) {
      console.error('库容汇总刷新失败:', error)
      ElMessage.error(error.message || '刷新失败')
    }
    return
  }

  loading.value = true
  try {
    await Promise.all([
      loadCapacity(currentWarehouse.value),
      loadWmsOverviewMap()
    ])
    wuhanArrivalRefreshToken.value += 1
    lastUpdateTime.value = new Date().toLocaleString('zh-CN')
    ElMessage.success('数据刷新成功')
  } catch (error) {
    console.error('刷新失败:', error)
    ElMessage.error(error.message || '刷新失败')
  } finally {
    loading.value = false
  }
}

async function handleSyncWmsAll() {
  if (viewOnlyMode) {
    ElMessage.info('查看版不支持同步操作')
    return
  }

  loading.value = true
  syncingWms.value = true
  try {
    const warehouseCodes = displayWarehouseCodes.value
    if (warehouseCodes.length === 0) {
      ElMessage.warning('暂无可同步仓库')
      return
    }

    let latestSyncTime = ''
    for (const warehouseCode of warehouseCodes) {
      const matchedConfig = getActiveWmsConfigForWarehouse(warehouseCode)
      if (!matchedConfig) {
        ElMessage.error(`${getWarehouseLabel(warehouseCode)}未设置生效WMS配置，批量中止`)
        return
      }

      const result = await syncWmsData(matchedConfig.id)
      if (!result.success) {
        ElMessage.error(`${getWarehouseLabel(warehouseCode)}同步失败，批量中止：${result.error}`)
        return
      }
      latestSyncTime = result.syncTime || latestSyncTime
    }

    await Promise.all([
      loadWmsOverviewMap(),
      loadSyncConfigData()
    ])
    lastUpdateTime.value = latestSyncTime || new Date().toLocaleString('zh-CN')
    ElMessage.success('四仓 WMS 同步成功')
  } catch (error) {
    console.error('WMS 批量同步失败:', error)
    ElMessage.error(error.message || 'WMS 批量同步失败')
  } finally {
    loading.value = false
    syncingWms.value = false
  }
}

async function openSyncConfigDialog() {
  if (viewOnlyMode) {
    ElMessage.info('查看版不支持配置管理')
    return
  }

  configDialogVisible.value = true
  configTab.value = 'feishu'
  feishuPage.value = 1
  wmsPage.value = 1
  detailDrawerVisible.value = false
  detailRow.value = null
  resetFeishuForm()
  resetArrivalFeishuForm()
  resetWmsForm()
  try {
    await loadSyncConfigData()
  } catch (error) {
    ElMessage.error(error.message || '加载配置失败')
  }
}

function editFeishuConfig(row) {
  feishuAdvancedOpen.value = true
  feishuForm.value = {
    warehouseCode: row.warehouseCode || getDefaultFeishuWarehouseCode(),
    baseUrl: row.baseUrl || 'https://open.feishu.cn',
    appId: row.appId || '',
    appSecret: row.appSecret || '',
    appToken: row.appToken || '',
    tableId: row.tableId || '',
    viewId: row.viewId || '',
    skipSslVerify: !!row.skipSslVerify,
    isActive: !!row.isActive
  }
}

function editWmsConfig(row) {
  wmsAdvancedOpen.value = true
  wmsForm.value = {
    warehouseCode: row.warehouseCode || '',
    baseUrl: row.baseUrl || '',
    apiKey: row.apiKey || '',
    appCode: row.appCode || '',
    inventorySummaryPath: row.inventorySummaryPath || '/api/wms/report/location/inventory/get_inventory_summary',
    manualTotalCapacity: row.manualTotalCapacity ?? null,
    skipSslVerify: !!row.skipSslVerify,
    description: row.description || '',
    isActive: !!row.isActive
  }
}

async function saveFeishuConfig() {
  const form = feishuForm.value
  if (!form.warehouseCode || !form.baseUrl || !form.appId || !form.appSecret) {
    ElMessage.warning('请完整填写飞书配置（含所属仓）')
    return
  }

  const payload = {
    name: buildFixedConfigName('feishu', form.warehouseCode),
    warehouse_code: form.warehouseCode,
    base_url: form.baseUrl.trim(),
    app_id: form.appId.trim(),
    app_secret: form.appSecret.trim(),
    app_token: form.appToken ? form.appToken.trim() : null,
    table_id: form.tableId ? form.tableId.trim() : null,
    view_id: form.viewId ? form.viewId.trim() : null,
    skip_ssl_verify: !!form.skipSslVerify,
    is_active: !!form.isActive
  }

  try {
    await createFeishuConfig(payload)
    await loadSyncConfigData()
    resetFeishuForm()
    ElMessage.success('飞书配置已保存')
  } catch (error) {
    ElMessage.error(error.message || '保存飞书配置失败')
  }
}

async function saveArrivalFeishuConfig() {
  const form = arrivalFeishuForm.value
  if (!form.baseUrl || !form.appId || !form.appSecret) {
    ElMessage.warning('请完整填写回货/到货飞书配置')
    return
  }

  const payload = {
    name: buildFixedConfigName('arrival-feishu', 'wuhan'),
    warehouse_code: 'wuhan',
    base_url: form.baseUrl.trim(),
    app_id: form.appId.trim(),
    app_secret: form.appSecret.trim(),
    app_token: form.appToken ? form.appToken.trim() : null,
    table_id: form.tableId ? form.tableId.trim() : null,
    view_id: form.viewId ? form.viewId.trim() : null,
    skip_ssl_verify: !!form.skipSslVerify,
    is_active: true
  }

  try {
    const current = currentArrivalFeishuConfig.value
    if (current?.id) {
      await updateArrivalFeishuConfig(current.id, payload)
    } else {
      await createArrivalFeishuConfig(payload)
    }
    await loadSyncConfigData()
    resetArrivalFeishuForm()
    ElMessage.success('回货/到货飞书配置已保存')
  } catch (error) {
    ElMessage.error(error.message || '保存回货/到货飞书配置失败')
  }
}

async function saveWmsConfig() {
  const form = wmsForm.value
  if (!form.warehouseCode || !form.baseUrl) {
    ElMessage.warning('请填写WMS名称、所属仓和接口地址')
    return
  }
  if (form.appCode && !form.apiKey) {
    ElMessage.warning('配置应用编码后，请同时填写 API Key / Cookie（访问令牌）')
    return
  }

  const payload = {
    name: buildFixedConfigName('wms', form.warehouseCode),
    warehouse_code: form.warehouseCode,
    base_url: form.baseUrl.trim(),
    api_key: form.apiKey ? form.apiKey.trim() : null,
    app_code: form.appCode ? form.appCode.trim() : null,
    inventory_summary_path: form.inventorySummaryPath ? form.inventorySummaryPath.trim() : null,
    manual_total_capacity: form.manualTotalCapacity === null || form.manualTotalCapacity === undefined
      ? null
      : Number(form.manualTotalCapacity),
    skip_ssl_verify: !!form.skipSslVerify,
    description: form.description ? form.description.trim() : null,
    is_active: !!form.isActive
  }

  try {
    await createWmsConfig(payload)
    await loadSyncConfigData()
    resetWmsForm()
    ElMessage.success('WMS 配置已保存')
  } catch (error) {
    ElMessage.error(error.message || '保存WMS配置失败')
  }
}
async function activateFeishu(id, warehouseCode) {
  try {
    await activateFeishuConfig(id, warehouseCode)
    await loadSyncConfigData()
    ElMessage.success('飞书同步目标已切换')
  } catch (error) {
    ElMessage.error(error.message || '切换飞书配置失败')
  }
}

async function activateArrivalFeishu(id) {
  try {
    await activateArrivalFeishuConfig(id, 'wuhan')
    await loadSyncConfigData()
    ElMessage.success('回货/到货飞书配置已设为生效')
  } catch (error) {
    ElMessage.error(error.message || '切换回货/到货飞书配置失败')
  }
}

async function activateWms(id, warehouseCode) {
  try {
    await activateWmsConfig(id, warehouseCode)
    await loadSyncConfigData()
    refreshActiveConfigIdsForCurrentWarehouse()
    ElMessage.success('WMS 同步目标已切换')
  } catch (error) {
    ElMessage.error(error.message || '切换WMS配置失败')
  }
}

onMounted(() => {
  initialize()
})
</script>

<style scoped>
.capacity-manage {
  display: flex;
  height: 100vh;
  width: 100%;
  overflow: hidden;
}

.content-area {
  flex: 1;
  overflow: auto;
  background-color: #f5f7fa;
}

.content-toolbar {
  margin: 14px 16px 0;
  padding: 10px 12px;
  border: 1px solid #e5eaf3;
  border-radius: 8px;
  background: #fff;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.toolbar-left {
  min-width: 0;
}

.toolbar-right {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 8px;
}

.current-warehouse-target-panel {
  margin: 10px 16px 0;
  padding: 10px 12px;
  border: 1px solid #e5eaf3;
  border-radius: 8px;
  background: #fff;
}

.target-row {
  display: flex;
  gap: 12px;
}

.target-item {
  flex: 1;
  min-width: 220px;
}

.target-title {
  margin-bottom: 6px;
  font-size: 13px;
  color: #606266;
}

.warehouse-switcher-title {
  font-size: 13px;
  color: #606266;
  margin-bottom: 8px;
}

.warehouse-switcher-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

@media (max-width: 1280px) {
  .content-toolbar {
    flex-direction: column;
  }

  .toolbar-right {
    width: 100%;
    justify-content: flex-start;
  }

  .target-row {
    flex-direction: column;
  }
}

.config-dialog-tabs {
  height: calc(92vh - 88px);
}

:deep(.config-dialog-tabs .el-tabs__content) {
  height: calc(100% - 40px);
}

:deep(.config-dialog-tabs .el-tab-pane) {
  height: 100%;
}

.config-pane {
  height: 100%;
}

.config-row {
  height: 100%;
}

:deep(.config-row .el-col) {
  height: 100%;
}

.config-col {
  display: flex;
}

.pane-card {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
}

:deep(.pane-card .el-card__header) {
  padding: 8px 12px;
  font-size: 13px;
}

:deep(.pane-card .el-card__body) {
  padding: 10px 12px;
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
}

.config-form {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
}

:deep(.config-form .el-form-item) {
  margin-bottom: 8px;
}

.advanced-toggle {
  margin-bottom: 6px;
}

.advanced-section {
  margin-bottom: 8px;
  padding: 6px 8px 2px;
  border: 1px solid #e5eaf3;
  border-radius: 6px;
  background-color: #f8fafc;
}

.form-actions {
  margin-top: auto;
  margin-bottom: 0 !important;
}

.table-area {
  flex: 1;
  min-height: 0;
}

:deep(.compact-table th.el-table__cell),
:deep(.compact-table td.el-table__cell) {
  padding-top: 6px;
  padding-bottom: 6px;
}

.table-pagination {
  margin-top: 8px;
  display: flex;
  justify-content: flex-end;
}

:deep(.table-pagination .el-pagination) {
  font-size: 12px;
}

:deep(.el-drawer__body) {
  padding-top: 8px;
}
</style>


