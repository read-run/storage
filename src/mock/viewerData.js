const TODAY = new Date().toISOString().slice(0, 10)

const WAREHOUSES = [
  { id: 1, code: 'wuhan', name: 'Wuhan Warehouse' },
  { id: 2, code: 'huanggang', name: 'Huanggang Warehouse' },
  { id: 3, code: 'tianmen', name: 'Tianmen Warehouse' },
  { id: 4, code: 'shenzhen', name: 'Shenzhen Warehouse' }
]

const PRODUCT_META = {
  'SKU-1001': { department: 'Food', boxQuantity: 24, boxVolume: 0.0213 },
  'SKU-1002': { department: 'Food', boxQuantity: 12, boxVolume: 0.033 },
  'SKU-2001': { department: 'Beverage', boxQuantity: 6, boxVolume: 0.0455 },
  'SKU-3001': { department: 'Household', boxQuantity: 20, boxVolume: 0.0268 },
  'SKU-4001': { department: 'PersonalCare', boxQuantity: 30, boxVolume: 0.0176 },
  'SKU-5001': { department: 'Frozen', boxQuantity: 16, boxVolume: 0.0292 }
}

const CAPACITY_ROWS = [
  { warehouseCode: 'wuhan', productCode: 'SKU-1001', planQuantity: 2600, actualQuantity: 2710, planVolume: 55.38, actualVolume: 57.72 },
  { warehouseCode: 'wuhan', productCode: 'SKU-1002', planQuantity: 1800, actualQuantity: 1730, planVolume: 59.4, actualVolume: 57.09 },
  { warehouseCode: 'wuhan', productCode: 'SKU-2001', planQuantity: 950, actualQuantity: 980, planVolume: 43.23, actualVolume: 44.59 },
  { warehouseCode: 'wuhan', productCode: 'SKU-3001', planQuantity: 1460, actualQuantity: 1510, planVolume: 39.13, actualVolume: 40.47 },
  { warehouseCode: 'huanggang', productCode: 'SKU-2001', planQuantity: 910, actualQuantity: 925, planVolume: 41.41, actualVolume: 42.09 },
  { warehouseCode: 'huanggang', productCode: 'SKU-3001', planQuantity: 1380, actualQuantity: 1310, planVolume: 36.98, actualVolume: 35.11 },
  { warehouseCode: 'huanggang', productCode: 'SKU-5001', planQuantity: 860, actualQuantity: 900, planVolume: 25.11, actualVolume: 26.28 },
  { warehouseCode: 'tianmen', productCode: 'SKU-1001', planQuantity: 1420, actualQuantity: 1360, planVolume: 30.25, actualVolume: 28.97 },
  { warehouseCode: 'tianmen', productCode: 'SKU-4001', planQuantity: 2120, actualQuantity: 2240, planVolume: 37.31, actualVolume: 39.42 },
  { warehouseCode: 'tianmen', productCode: 'SKU-5001', planQuantity: 1260, actualQuantity: 1240, planVolume: 36.79, actualVolume: 36.21 },
  { warehouseCode: 'shenzhen', productCode: 'SKU-1001', planQuantity: 2380, actualQuantity: 2460, planVolume: 50.69, actualVolume: 52.39 },
  { warehouseCode: 'shenzhen', productCode: 'SKU-2001', planQuantity: 1120, actualQuantity: 1080, planVolume: 50.96, actualVolume: 49.14 },
  { warehouseCode: 'shenzhen', productCode: 'SKU-4001', planQuantity: 1980, actualQuantity: 2050, planVolume: 34.85, actualVolume: 36.08 }
]

const YESTERDAY = new Date(Date.now() - 24 * 60 * 60 * 1000).toISOString().slice(0, 10)
const TWO_DAYS_AGO = new Date(Date.now() - 48 * 60 * 60 * 1000).toISOString().slice(0, 10)

const WUHAN_ARRIVAL_ROWS = [
  {
    id: 1,
    sourceRecordId: 'arrival-1',
    snapshotDate: YESTERDAY,
    productCode: 'SKU-1001',
    department: 'Food',
    planQuantity: 1200,
    planVolume: 26.8,
    actualQuantity: 1180,
    actualVolume: 26.1
  },
  {
    id: 2,
    sourceRecordId: 'arrival-2',
    snapshotDate: YESTERDAY,
    productCode: 'SKU-1002',
    department: 'Food',
    planQuantity: 800,
    planVolume: 20.2,
    actualQuantity: 0,
    actualVolume: 0
  },
  {
    id: 3,
    sourceRecordId: 'arrival-3',
    snapshotDate: YESTERDAY,
    productCode: 'SKU-2001',
    department: 'Beverage',
    planQuantity: 420,
    planVolume: 19.1,
    actualQuantity: 460,
    actualVolume: 20.7
  },
  {
    id: 4,
    sourceRecordId: 'arrival-4',
    snapshotDate: TWO_DAYS_AGO,
    productCode: 'SKU-3001',
    department: 'Household',
    planQuantity: 520,
    planVolume: 14.4,
    actualQuantity: 500,
    actualVolume: 13.9
  }
]

const ARRIVAL_ROWS_BY_WAREHOUSE = {
  wuhan: WUHAN_ARRIVAL_ROWS,
  huanggang: WUHAN_ARRIVAL_ROWS.map((row) => ({
    ...row,
    id: row.id + 100,
    sourceRecordId: `hg-${row.sourceRecordId}`,
    productCode: `HG-${row.productCode}`,
    department: row.department || '黄冈',
    planQuantity: roundTo(toSafeNumber(row.planQuantity) * 0.82, 0),
    planVolume: roundTo(toSafeNumber(row.planVolume) * 0.84, 2),
    actualQuantity: roundTo(toSafeNumber(row.actualQuantity) * 0.8, 0),
    actualVolume: roundTo(toSafeNumber(row.actualVolume) * 0.81, 2)
  })),
  tianmen: WUHAN_ARRIVAL_ROWS.map((row) => ({
    ...row,
    id: row.id + 200,
    sourceRecordId: `tm-${row.sourceRecordId}`,
    productCode: `TM-${row.productCode}`,
    department: row.department || '天门',
    planQuantity: roundTo(toSafeNumber(row.planQuantity) * 0.73, 0),
    planVolume: roundTo(toSafeNumber(row.planVolume) * 0.75, 2),
    actualQuantity: roundTo(toSafeNumber(row.actualQuantity) * 0.72, 0),
    actualVolume: roundTo(toSafeNumber(row.actualVolume) * 0.73, 2)
  }))
}

const WMS_OVERVIEW_BY_WAREHOUSE = {
  wuhan: {
    warehouseName: 'Wuhan Warehouse',
    totalCapacity: 65142.8,
    inventoryVolume: 52677.36,
    remainCapacity: 12465.44,
    usageRate: 80.86,
    totalLocationCount: 52288,
    emptyLocationCount: 5249,
    replenishTaskCount: 79,
    replenishPieces: 11590,
    replenishVolume: 11,
    transferTaskCount: 382,
    usedVolume: 51936,
    remainVolume: 4947,
    snapshotAt: getDateTimeString()
  },
  huanggang: {
    warehouseName: 'Huanggang Warehouse',
    totalCapacity: 24500,
    inventoryVolume: 17150,
    remainCapacity: 7350,
    usageRate: 70,
    totalLocationCount: 18500,
    emptyLocationCount: 2990,
    replenishTaskCount: 22,
    replenishPieces: 3010,
    replenishVolume: 5.1,
    transferTaskCount: 98,
    usedVolume: 16680,
    remainVolume: 3820,
    snapshotAt: getDateTimeString()
  },
  tianmen: {
    warehouseName: 'Tianmen Warehouse',
    totalCapacity: 28900,
    inventoryVolume: 20680,
    remainCapacity: 8220,
    usageRate: 71.56,
    totalLocationCount: 21200,
    emptyLocationCount: 3270,
    replenishTaskCount: 36,
    replenishPieces: 4830,
    replenishVolume: 7.8,
    transferTaskCount: 124,
    usedVolume: 20130,
    remainVolume: 4470,
    snapshotAt: getDateTimeString()
  },
  shenzhen: {
    warehouseName: 'Shenzhen Warehouse',
    totalCapacity: 56280,
    inventoryVolume: 43120,
    remainCapacity: 13160,
    usageRate: 76.62,
    totalLocationCount: 43800,
    emptyLocationCount: 6120,
    replenishTaskCount: 57,
    replenishPieces: 7920,
    replenishVolume: 9.4,
    transferTaskCount: 208,
    usedVolume: 42230,
    remainVolume: 5270,
    snapshotAt: getDateTimeString()
  }
}

const SYNC_CONFIGS = {
  feishuConfigs: [
    {
      id: 1,
      name: '武汉仓-飞书',
      warehouseCode: 'wuhan',
      baseUrl: 'https://open.feishu.cn',
      appId: 'placeholder_wuhan',
      appSecret: 'placeholder_secret_wuhan',
      appToken: 'placeholder_token_wuhan',
      tableId: 'placeholder_table_wuhan',
      viewId: null,
      isActive: true,
      skipSslVerify: false,
      lastSyncAt: getDateTimeString()
    },
    {
      id: 2,
      name: '黄冈仓-飞书',
      warehouseCode: 'huanggang',
      baseUrl: 'https://open.feishu.cn',
      appId: 'placeholder_huanggang',
      appSecret: 'placeholder_secret_huanggang',
      appToken: 'placeholder_token_huanggang',
      tableId: 'placeholder_table_huanggang',
      viewId: null,
      isActive: true,
      skipSslVerify: false,
      lastSyncAt: getDateTimeString()
    },
    {
      id: 3,
      name: '天门仓-飞书',
      warehouseCode: 'tianmen',
      baseUrl: 'https://open.feishu.cn',
      appId: 'placeholder_tianmen',
      appSecret: 'placeholder_secret_tianmen',
      appToken: 'placeholder_token_tianmen',
      tableId: 'placeholder_table_tianmen',
      viewId: null,
      isActive: true,
      skipSslVerify: false,
      lastSyncAt: getDateTimeString()
    },
    {
      id: 4,
      name: '深圳仓-飞书',
      warehouseCode: 'shenzhen',
      baseUrl: 'https://open.feishu.cn',
      appId: 'placeholder_shenzhen',
      appSecret: 'placeholder_secret_shenzhen',
      appToken: 'placeholder_token_shenzhen',
      tableId: 'placeholder_table_shenzhen',
      viewId: null,
      isActive: true,
      skipSslVerify: false,
      lastSyncAt: getDateTimeString()
    }
  ],
  arrivalFeishuConfigs: [
    {
      id: 101,
      name: '武汉仓-回货到货飞书',
      warehouseCode: 'wuhan',
      baseUrl: 'https://open.feishu.cn',
      appId: 'placeholder_arrival_wuhan',
      appSecret: 'placeholder_arrival_secret_wuhan',
      appToken: 'placeholder_arrival_token_wuhan',
      tableId: 'placeholder_arrival_table_wuhan',
      viewId: null,
      isActive: true,
      skipSslVerify: false,
      lastSyncAt: getDateTimeString()
    }
  ],
  wmsConfigs: [
    {
      id: 1,
      name: '武汉仓-WMS',
      warehouseCode: 'wuhan',
      baseUrl: 'https://wms.example.com',
      apiKey: 'placeholder_key_wuhan',
      appCode: 'wuhan_wms_app',
      inventorySummaryPath: '/api/wms/report/location/inventory/get_inventory_summary',
      manualTotalCapacity: 65142.8,
      skipSslVerify: false,
      description: '请填写真实连接参数',
      isActive: true,
      lastSyncAt: getDateTimeString()
    },
    {
      id: 2,
      name: '黄冈仓-WMS',
      warehouseCode: 'huanggang',
      baseUrl: 'https://wms.example.com',
      apiKey: 'placeholder_key_huanggang',
      appCode: 'huanggang_wms_app',
      inventorySummaryPath: '/api/wms/report/location/inventory/get_inventory_summary',
      manualTotalCapacity: 24500,
      skipSslVerify: false,
      description: '请填写真实连接参数',
      isActive: true,
      lastSyncAt: getDateTimeString()
    },
    {
      id: 3,
      name: '天门仓-WMS',
      warehouseCode: 'tianmen',
      baseUrl: 'https://wms.example.com',
      apiKey: 'placeholder_key_tianmen',
      appCode: 'tianmen_wms_app',
      inventorySummaryPath: '/api/wms/report/location/inventory/get_inventory_summary',
      manualTotalCapacity: 28900,
      skipSslVerify: false,
      description: '请填写真实连接参数',
      isActive: true,
      lastSyncAt: getDateTimeString()
    },
    {
      id: 4,
      name: '深圳仓-WMS',
      warehouseCode: 'shenzhen',
      baseUrl: 'https://wms.example.com',
      apiKey: 'placeholder_key_shenzhen',
      appCode: 'shenzhen_wms_app',
      inventorySummaryPath: '/api/wms/report/location/inventory/get_inventory_summary',
      manualTotalCapacity: 56280,
      skipSslVerify: false,
      description: '请填写真实连接参数',
      isActive: true,
      lastSyncAt: getDateTimeString()
    }
  ],
  activeFeishuConfigIds: {
    wuhan: 1,
    huanggang: 2,
    tianmen: 3,
    shenzhen: 4
  },
  activeArrivalFeishuConfigIds: {
    wuhan: 101
  },
  activeWmsConfigIds: {
    wuhan: 1,
    huanggang: 2,
    tianmen: 3,
    shenzhen: 4
  }
}

const FEISHU_BOT_PUSH_CONFIG = {
  scene: 'capacity_summary_daily',
  isEnabled: true,
  pushTime: '08:30',
  timezone: 'Asia/Shanghai',
  messageFormat: 'image',
  messageScope: 'warehouse_summary',
  messageType: 'image',
  baseUrl: 'https://open.feishu.cn',
  appId: 'cli_mock_feishu_app_id',
  appSecret: 'mock_feishu_app_secret',
  ownerEmail: '917627@winnermedical.com',
  ownerMobile: '15997244248',
  skipSslVerify: false,
  receiverDisplay: '917***@winnermedical.com / 159****4248',
  receiverSourceCandidates: ['email', 'mobile'],
  resolvedOpenIdMasked: '',
  resolvedFrom: null,
  lastResolvedAt: null,
  lastResolveStatus: null,
  lastResolveMessage: null,
  lastPushAt: null,
  lastPushStatus: null,
  lastPushTrigger: null,
  lastPushMessage: null,
  lastPushedBusinessDate: null,
  lastImageRenderedAt: null,
  lastImageUploadStatus: null,
  lastImageUploadMessage: null,
  nextScheduledAt: null
}

function getDateTimeString() {
  return new Date().toLocaleString('zh-CN')
}

function clone(value) {
  return JSON.parse(JSON.stringify(value))
}

function roundTo(value, decimals = 2) {
  const factor = 10 ** decimals
  return Math.round(Number(value || 0) * factor) / factor
}

function createItem(row, index) {
  const meta = PRODUCT_META[row.productCode] || {
    department: '',
    boxQuantity: 0,
    boxVolume: 0
  }

  return {
    id: index + 1,
    productCode: row.productCode,
    department: meta.department,
    planQuantity: row.planQuantity,
    actualQuantity: row.actualQuantity,
    planVolume: row.planVolume,
    actualVolume: row.actualVolume,
    overReceive: roundTo(row.actualVolume - row.planVolume, 2),
    boxQuantity: meta.boxQuantity,
    boxVolume: meta.boxVolume,
    snapshotDate: TODAY,
    syncSource: 'mock'
  }
}

function buildSummary(items) {
  return {
    totalPlanVolume: roundTo(items.reduce((sum, item) => sum + Number(item.planVolume || 0), 0), 2),
    totalActualVolume: roundTo(items.reduce((sum, item) => sum + Number(item.actualVolume || 0), 0), 2),
    totalOverReceive: roundTo(items.reduce((sum, item) => sum + Number(item.overReceive || 0), 0), 2),
    productCount: items.length
  }
}

function getTargetWarehouseCode(warehouseCode) {
  if (!warehouseCode) {
    return WAREHOUSES[0].code
  }

  const matched = WAREHOUSES.find((item) => item.code === warehouseCode)
  return matched ? matched.code : warehouseCode
}

function getActiveFeishuConfigIdByWarehouse(warehouseCode) {
  const code = getTargetWarehouseCode(warehouseCode)
  return SYNC_CONFIGS.activeFeishuConfigIds?.[code] || null
}

function getActiveWmsConfigIdByWarehouse(warehouseCode) {
  const code = getTargetWarehouseCode(warehouseCode)
  return SYNC_CONFIGS.activeWmsConfigIds?.[code] || null
}

function getActiveArrivalFeishuConfigIdByWarehouse(warehouseCode) {
  const code = getTargetWarehouseCode(warehouseCode)
  return (
    SYNC_CONFIGS.activeConfigIds?.['return-plan-feishu']?.[code]
    || SYNC_CONFIGS.activeArrivalFeishuConfigIds?.[code]
    || null
  )
}

function toSafeNumber(value) {
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

function matchesKeyword(value, keyword) {
  if (!keyword) return true
  return String(value || '').toLowerCase().includes(String(keyword).toLowerCase())
}

export function getMockWarehouses() {
  return clone(WAREHOUSES)
}

export function getMockCapacityRecords(warehouseCode) {
  const code = getTargetWarehouseCode(warehouseCode)
  const warehouse = WAREHOUSES.find((item) => item.code === code) || {
    id: 0,
    code,
    name: code
  }

  const items = CAPACITY_ROWS
    .filter((item) => item.warehouseCode === code)
    .map((item, index) => createItem(item, index))
    .sort((a, b) => Number(b.actualVolume || 0) - Number(a.actualVolume || 0))

  return {
    warehouse: clone(warehouse),
    items,
    summary: buildSummary(items),
    snapshotDate: TODAY
  }
}

export function getMockWmsOverview(warehouseCode) {
  if (warehouseCode) {
    const matched = WMS_OVERVIEW_BY_WAREHOUSE[warehouseCode]
    return matched ? clone({ [warehouseCode]: matched }) : {}
  }

  return clone(WMS_OVERVIEW_BY_WAREHOUSE)
}

export function getMockSyncConfigs() {
  const capacityFeishuConfigs = clone(SYNC_CONFIGS.feishuConfigs || [])
  const capacityWmsConfigs = clone(SYNC_CONFIGS.wmsConfigs || [])
  const returnPlanFeishuConfigs = clone(
    (SYNC_CONFIGS.arrivalFeishuConfigs || []).filter((item) => !item.businessType || item.businessType === 'return_plan')
  )
  const arrivalStatusFeishuConfigs = clone(
    (SYNC_CONFIGS.arrivalStatusFeishuConfigs || []).length > 0
      ? SYNC_CONFIGS.arrivalStatusFeishuConfigs
      : capacityFeishuConfigs
        .filter((item) => ['wuhan', 'huanggang', 'tianmen'].includes(item.warehouseCode))
        .map((item) => ({
          ...item,
          id: item.id + 200,
          name: `${item.warehouseCode} 到货情况-飞书`,
          businessType: 'arrival_status',
          appId: `placeholder_arrival_status_${item.warehouseCode}`,
          appSecret: `placeholder_arrival_status_secret_${item.warehouseCode}`,
          appToken: `placeholder_arrival_status_token_${item.warehouseCode}`,
          tableId: `placeholder_arrival_status_table_${item.warehouseCode}`
        }))
  )
  const arrivalStatusWmsConfigs = clone(
    (SYNC_CONFIGS.arrivalStatusWmsConfigs || []).length > 0
      ? SYNC_CONFIGS.arrivalStatusWmsConfigs
      : capacityWmsConfigs
        .filter((item) => ['wuhan', 'huanggang', 'tianmen'].includes(item.warehouseCode))
        .map((item) => ({
          ...item,
          id: item.id + 300,
          name: `${item.warehouseCode} 到货情况-WMS`,
          appCode: `${item.warehouseCode}_arrival_wms_app`
        }))
  )

  const activeConfigIds = {
    'capacity-feishu': clone(SYNC_CONFIGS.activeFeishuConfigIds || {}),
    'capacity-wms': clone(SYNC_CONFIGS.activeWmsConfigIds || {}),
    'return-plan-feishu': clone(SYNC_CONFIGS.activeArrivalFeishuConfigIds || {}),
    'arrival-status-feishu': Object.fromEntries(arrivalStatusFeishuConfigs.map((item) => [item.warehouseCode, item.id])),
    'arrival-status-wms': Object.fromEntries(arrivalStatusWmsConfigs.map((item) => [item.warehouseCode, item.id]))
  }

  return {
    ...clone(SYNC_CONFIGS),
    capacityFeishuConfigs,
    capacityWmsConfigs,
    returnPlanFeishuConfigs,
    arrivalStatusFeishuConfigs,
    arrivalStatusWmsConfigs,
    activeConfigIds
  }
}

export function getMockFeishuBotPushConfig() {
  const now = new Date()
  const next = new Date(now)
  const [hour, minute] = String(FEISHU_BOT_PUSH_CONFIG.pushTime || '08:30').split(':').map((item) => Number(item || 0))
  next.setHours(hour, minute, 0, 0)
  if (next <= now) {
    next.setDate(next.getDate() + 1)
  }

  return {
    ...clone(FEISHU_BOT_PUSH_CONFIG),
    nextScheduledAt: next.toLocaleString('zh-CN')
  }
}

export function updateMockFeishuBotPushConfig(payload = {}) {
  FEISHU_BOT_PUSH_CONFIG.isEnabled = Boolean(payload.is_enabled)
  FEISHU_BOT_PUSH_CONFIG.pushTime = payload.push_time || FEISHU_BOT_PUSH_CONFIG.pushTime
  FEISHU_BOT_PUSH_CONFIG.baseUrl = payload.base_url || FEISHU_BOT_PUSH_CONFIG.baseUrl
  FEISHU_BOT_PUSH_CONFIG.appId = payload.app_id || FEISHU_BOT_PUSH_CONFIG.appId
  FEISHU_BOT_PUSH_CONFIG.appSecret = payload.app_secret || FEISHU_BOT_PUSH_CONFIG.appSecret
  FEISHU_BOT_PUSH_CONFIG.ownerEmail = payload.owner_email || ''
  FEISHU_BOT_PUSH_CONFIG.ownerMobile = payload.owner_mobile || ''
  FEISHU_BOT_PUSH_CONFIG.skipSslVerify = Boolean(payload.skip_ssl_verify)
  FEISHU_BOT_PUSH_CONFIG.receiverDisplay = `${FEISHU_BOT_PUSH_CONFIG.ownerEmail ? '917***@winnermedical.com' : '-'} / ${FEISHU_BOT_PUSH_CONFIG.ownerMobile ? '159****4248' : '-'}`

  return getMockFeishuBotPushConfig()
}

export function testMockFeishuBotPush() {
  const cards = ['wuhan', 'huanggang', 'tianmen'].map((code) => {
    const overview = WMS_OVERVIEW_BY_WAREHOUSE[code]
    const title = code === 'wuhan' ? '武汉仓库容数据' : code === 'huanggang' ? '黄冈仓库容数据' : '天门仓库容数据'
    const totalCapacity = Number(overview.totalCapacity || 0)
    const usedCapacity = Number(overview.inventoryVolume || 0)
    const unusedCapacity = Number(overview.remainCapacity || 0)
    const usageRate = roundTo(usedCapacity / (totalCapacity || 1) * 100, 2)

    return {
      key: code,
      title,
      sourceDate: YESTERDAY,
      unusedCapacity,
      usageRate,
      totalCapacity,
      usedCapacity,
      empty: false,
      emptyMessage: null,
      attentionMessage: null
    }
  })

  const digest = {
    generatedAt: getDateTimeString(),
    expectedBusinessDate: YESTERDAY,
    cards,
    warehouses: ['wuhan', 'huanggang', 'tianmen'].map((code) => {
      const overview = WMS_OVERVIEW_BY_WAREHOUSE[code]
      const usageRate = roundTo(Number(overview.inventoryVolume || 0) / Number(overview.totalCapacity || 1) * 100, 2)
      return {
        warehouseCode: code,
        warehouseName: code === 'wuhan' ? '武汉仓' : code === 'huanggang' ? '黄冈仓' : '天门仓',
        totalCapacity: Number(overview.totalCapacity || 0),
        usedCapacity: Number(overview.inventoryVolume || 0),
        unusedCapacity: Number(overview.remainCapacity || 0),
        usageRate,
        sourceDate: YESTERDAY,
        hasData: true,
        isStale: false,
        statusTags: usageRate >= 85 ? ['正常', '高负载'] : ['正常']
      }
    }),
    overall: {
      highestUsageWarehouse: {
        warehouseCode: 'wuhan',
        warehouseName: '武汉仓',
        usageRate: 80.86
      },
      highRiskWarehouses: [],
      abnormalWarehouses: [],
      hasAnyData: true
    }
  }

  FEISHU_BOT_PUSH_CONFIG.lastResolvedAt = getDateTimeString()
  FEISHU_BOT_PUSH_CONFIG.lastResolveStatus = 'success'
  FEISHU_BOT_PUSH_CONFIG.lastResolveMessage = '已通过邮箱解析接收人。'
  FEISHU_BOT_PUSH_CONFIG.lastPushAt = getDateTimeString()
  FEISHU_BOT_PUSH_CONFIG.lastPushStatus = 'success'
  FEISHU_BOT_PUSH_CONFIG.lastPushTrigger = 'manual'
  FEISHU_BOT_PUSH_CONFIG.lastPushMessage = '飞书库容汇总图片推送成功。'
  FEISHU_BOT_PUSH_CONFIG.resolvedFrom = 'email'
  FEISHU_BOT_PUSH_CONFIG.resolvedOpenIdMasked = 'ou_1***9abc'
  FEISHU_BOT_PUSH_CONFIG.lastImageRenderedAt = getDateTimeString()
  FEISHU_BOT_PUSH_CONFIG.lastImageUploadStatus = 'success'
  FEISHU_BOT_PUSH_CONFIG.lastImageUploadMessage = '图片上传成功'

  return {
    trigger: 'manual',
    messageType: 'image',
    receiver: {
      openId: 'ou_mock_receiver',
      resolvedFrom: 'email',
      resolvedOpenIdMasked: FEISHU_BOT_PUSH_CONFIG.resolvedOpenIdMasked
    },
    resolvedOpenIdMasked: FEISHU_BOT_PUSH_CONFIG.resolvedOpenIdMasked,
    summaryDigest: digest,
    imageMeta: {
      imagePath: '/mock/capacity-summary.png',
      imageFilename: 'capacity-summary.png',
      mimeType: 'image/png',
      width: 1560,
      height: 760
    },
    pushResult: {
      messageId: 'om_mock_message_id'
    }
  }
}

export function getMockFeishuSyncResult(warehouseCode, feishuConfigId) {
  const payload = getMockCapacityRecords(warehouseCode)

  return {
    success: true,
    data: payload.items,
    summary: payload.summary,
    meta: {
      mock: true,
      feishuConfigId: feishuConfigId || getActiveFeishuConfigIdByWarehouse(warehouseCode)
    },
    syncTime: getDateTimeString()
  }
}

export function getMockWmsSyncResult(wmsConfigId, warehouseCode) {
  return {
    success: true,
    data: {
      overviewByWarehouse: getMockWmsOverview()
    },
    meta: {
      mock: true,
      wmsConfigId: wmsConfigId || getActiveWmsConfigIdByWarehouse(warehouseCode)
    },
    syncTime: getDateTimeString()
  }
}

export function getMockWuhanArrivalQueries(params = {}) {
  const warehouseCode = ['wuhan', 'huanggang', 'tianmen'].includes(params.warehouse_code)
    ? params.warehouse_code
    : 'wuhan'
  const sourceRows = clone(ARRIVAL_ROWS_BY_WAREHOUSE[warehouseCode] || [])
  const queryType = params.query_type === 'actual' ? 'actual' : 'plan'
  const page = Math.max(1, Number(params.page || 1))
  const pageSize = Math.max(1, Number(params.page_size || 20))
  const availableDates = Array.from(new Set(sourceRows.map((item) => item.snapshotDate))).sort((a, b) => (a < b ? 1 : -1))
  const selectedDate = params.snapshot_date
    || (queryType === 'actual' ? (availableDates[0] || '') : '')

  const quantityKey = queryType === 'actual' ? 'actualQuantity' : 'planQuantity'
  const volumeKey = queryType === 'actual' ? 'actualVolume' : 'planVolume'

  const quantityMin = params.quantity_min === undefined || params.quantity_min === null || params.quantity_min === ''
    ? null
    : toSafeNumber(params.quantity_min)
  const quantityMax = params.quantity_max === undefined || params.quantity_max === null || params.quantity_max === ''
    ? null
    : toSafeNumber(params.quantity_max)
  const volumeMin = params.volume_min === undefined || params.volume_min === null || params.volume_min === ''
    ? null
    : toSafeNumber(params.volume_min)
  const volumeMax = params.volume_max === undefined || params.volume_max === null || params.volume_max === ''
    ? null
    : toSafeNumber(params.volume_max)

  let list = sourceRows
    .filter((item) => !selectedDate || item.snapshotDate === selectedDate)
    .filter((item) => matchesKeyword(item.productCode, params.product_keyword))
    .filter((item) => matchesKeyword(item.department, params.department_keyword))
    .filter((item) => quantityMin === null || toSafeNumber(item[quantityKey]) >= quantityMin)
    .filter((item) => quantityMax === null || toSafeNumber(item[quantityKey]) <= quantityMax)
    .filter((item) => volumeMin === null || toSafeNumber(item[volumeKey]) >= volumeMin)
    .filter((item) => volumeMax === null || toSafeNumber(item[volumeKey]) <= volumeMax)

  if (queryType === 'actual') {
    list = list.filter((item) => toSafeNumber(item.actualQuantity) > 0 || toSafeNumber(item.actualVolume) > 0)
  }

  list = list
    .slice()
    .sort((a, b) => (
      toSafeNumber(b[quantityKey]) - toSafeNumber(a[quantityKey])
      || toSafeNumber(b[volumeKey]) - toSafeNumber(a[volumeKey])
      || String(b.snapshotDate).localeCompare(String(a.snapshotDate))
    ))
    .map((item) => ({
      ...item,
      quantity: toSafeNumber(item[quantityKey]),
      volume: toSafeNumber(item[volumeKey])
    }))

  const total = list.length
  const start = (page - 1) * pageSize
  const paged = list.slice(start, start + pageSize)

  return {
    queryType,
    warehouseCode,
    availableDates,
    selectedDate,
    list: paged,
    pagination: {
      total,
      page,
      pageSize
    }
  }
}

export function getMockFeishuArrivalSyncResult(input = null, warehouseCodeLegacy = 'wuhan') {
  const payload = (
    input !== null
    && typeof input === 'object'
    && !Array.isArray(input)
  )
    ? input
    : {
        arrival_feishu_config_id: input || null,
        warehouse_code: warehouseCodeLegacy || 'wuhan',
        sync_scope: 'current'
      }

  const syncScope = payload.sync_scope === 'all' ? 'all' : 'current'
  const targetCodes = syncScope === 'all'
    ? ['wuhan', 'huanggang', 'tianmen']
    : [payload.warehouse_code || 'wuhan']

  const perWarehouse = Object.fromEntries(
    targetCodes.map((code) => {
      const list = ARRIVAL_ROWS_BY_WAREHOUSE[code] || []
      return [code, {
        warehouse: { code },
        totalRecords: list.length,
        acceptedRecords: list.length,
        skippedRecords: 0,
        ingestedRowCount: list.length
      }]
    })
  )

  const firstWarehouseCode = targetCodes[0] || 'wuhan'
  const firstArrivalConfigId = payload.arrival_feishu_config_id || getActiveArrivalFeishuConfigIdByWarehouse(firstWarehouseCode)

  return {
    success: true,
    data: {
      warehouse: {
        code: firstWarehouseCode
      }
    },
    meta: {
      mock: true,
      arrivalFeishuConfigId: firstArrivalConfigId,
      ingestedRowCount: perWarehouse[firstWarehouseCode]?.ingestedRowCount || 0,
      perWarehouse,
      failedWarehouses: []
    },
    syncTime: getDateTimeString()
  }
}
