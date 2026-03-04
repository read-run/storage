import http from './http.js'
import config from '../config/index.js'
import {
  getMockCapacityRecords,
  getMockWarehouses,
  getMockWmsOverview,
  getMockWmsSyncResult
} from '../mock/viewerData.js'

function normalizeError(error, fallback) {
  return error?.response?.data?.message || error?.message || fallback
}

export async function getWarehouses() {
  if (config.useMockData) {
    return getMockWarehouses()
  }

  try {
    const response = await http.get('/warehouses')
    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载仓库列表失败')
    }
    return response.data.data || []
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockWarehouses()
    }
    throw new Error(normalizeError(error, '加载仓库列表失败'))
  }
}

export async function getCapacityRecords(warehouseCode, snapshotDate) {
  if (config.useMockData) {
    return getMockCapacityRecords(warehouseCode)
  }

  try {
    const response = await http.get('/capacity-records', {
      params: {
        warehouse_code: warehouseCode || undefined,
        snapshot_date: snapshotDate || undefined,
        _ts: Date.now()
      }
    })

    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载库容数据失败')
    }

    return response.data.data
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockCapacityRecords(warehouseCode)
    }
    throw new Error(normalizeError(error, '加载库容数据失败'))
  }
}

export async function getWmsOverview(warehouseCode) {
  if (config.useMockData) {
    return getMockWmsOverview(warehouseCode)
  }

  try {
    const response = await http.get('/wms-overviews', {
      params: {
        warehouse_code: warehouseCode || undefined,
        _ts: Date.now()
      }
    })

    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载 WMS 概览失败')
    }

    return response.data.data?.overviewByWarehouse || {}
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockWmsOverview(warehouseCode)
    }
    throw new Error(normalizeError(error, '加载 WMS 概览失败'))
  }
}

export async function getCapacityForecast(params = {}) {
  if (config.useMockData) {
    return {
      metric: params.metric || 'used_capacity',
      from: params.from || '',
      to: params.to || '',
      today: '',
      futureStartDate: '',
      dates: [],
      warehouses: {
        wuhan: { name: '武汉仓', values: [] },
        huanggang: { name: '黄冈仓', values: [] },
        tianmen: { name: '天门仓', values: [] }
      }
    }
  }

  try {
    const response = await http.get('/capacity-forecast', {
      params: {
        metric: params.metric || 'used_capacity',
        from: params.from || undefined,
        to: params.to || undefined,
        _ts: Date.now()
      }
    })

    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载库容预测失败')
    }

    return response.data.data || {
      metric: params.metric || 'used_capacity',
      from: params.from || '',
      to: params.to || '',
      today: '',
      futureStartDate: '',
      dates: [],
      warehouses: {}
    }
  } catch (error) {
    throw new Error(normalizeError(error, '加载库容预测失败'))
  }
}

export async function syncWmsData(wmsConfigId) {
  if (config.useMockData) {
    return getMockWmsSyncResult(wmsConfigId)
  }

  try {
    const response = await http.post('/sync/wms', {
      wms_config_id: wmsConfigId || null
    })

    if (!response.data?.success) {
      throw new Error(response.data?.message || 'WMS 同步失败')
    }

    return {
      success: true,
      data: response.data.data || { overviewByWarehouse: {} },
      meta: response.data.meta || {},
      syncTime: response.data.syncTime || new Date().toLocaleString('zh-CN')
    }
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockWmsSyncResult(wmsConfigId)
    }

    return {
      success: false,
      error: normalizeError(error, 'WMS 同步失败'),
      syncTime: new Date().toLocaleString('zh-CN')
    }
  }
}
