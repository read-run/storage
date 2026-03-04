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
  activeWmsConfigIds: {
    wuhan: 1,
    huanggang: 2,
    tianmen: 3,
    shenzhen: 4
  }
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
  return clone(SYNC_CONFIGS)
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
