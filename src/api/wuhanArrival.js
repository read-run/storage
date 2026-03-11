import http from './http.js'
import config from '../config/index.js'
import {
  getMockFeishuArrivalSyncResult,
  getMockWuhanArrivalQueries
} from '../mock/viewerData.js'

function normalizeError(error, fallback) {
  return error?.response?.data?.message || error?.message || fallback
}

export async function getWuhanArrivalQueries(params = {}) {
  if (config.useMockData) {
    return getMockWuhanArrivalQueries(params)
  }

  try {
    const response = await http.get('/wuhan-arrival-queries', {
      params: {
        query_type: params.query_type || 'plan',
        warehouse_code: params.warehouse_code || 'wuhan',
        snapshot_date: params.snapshot_date || undefined,
        product_keyword: params.product_keyword || undefined,
        department_keyword: params.department_keyword || undefined,
        quantity_min: params.quantity_min ?? undefined,
        quantity_max: params.quantity_max ?? undefined,
        volume_min: params.volume_min ?? undefined,
        volume_max: params.volume_max ?? undefined,
        page: params.page || 1,
        page_size: params.page_size || 20,
        _ts: Date.now()
      }
    })

    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载回货/到货查询失败')
    }

    return response.data.data || {
      queryType: params.query_type || 'plan',
      availableDates: [],
      selectedDate: null,
      list: [],
      pagination: {
        total: 0,
        page: Number(params.page || 1),
        pageSize: Number(params.page_size || 20)
      }
    }
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockWuhanArrivalQueries(params)
    }
    throw new Error(normalizeError(error, '加载回货/到货查询失败'))
  }
}

export async function syncFeishuArrival(optionsOrConfigId = null, warehouseCode = 'wuhan') {
  const normalizedPayload = (
    optionsOrConfigId !== null
    && typeof optionsOrConfigId === 'object'
    && !Array.isArray(optionsOrConfigId)
  )
    ? {
        arrival_feishu_config_id: optionsOrConfigId.arrival_feishu_config_id || null,
        warehouse_code: optionsOrConfigId.warehouse_code || 'wuhan',
        sync_scope: optionsOrConfigId.sync_scope || 'current'
      }
    : {
        arrival_feishu_config_id: optionsOrConfigId || null,
        warehouse_code: warehouseCode || 'wuhan',
        sync_scope: 'current'
      }

  if (config.useMockData) {
    return getMockFeishuArrivalSyncResult(normalizedPayload)
  }

  try {
    const response = await http.post('/sync/feishu-arrival', normalizedPayload)

    if (!response.data?.success) {
      throw new Error(response.data?.message || '回货/到货飞书同步失败')
    }

    return {
      success: true,
      data: response.data.data || {},
      meta: response.data.meta || {},
      syncTime: response.data.syncTime || new Date().toLocaleString('zh-CN')
    }
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockFeishuArrivalSyncResult(normalizedPayload)
    }

    return {
      success: false,
      error: normalizeError(error, '回货/到货飞书同步失败'),
      syncTime: new Date().toLocaleString('zh-CN')
    }
  }
}
