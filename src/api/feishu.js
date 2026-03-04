import http from './http.js'
import config from '../config/index.js'
import { getMockFeishuSyncResult } from '../mock/viewerData.js'

function normalizeError(error, fallback) {
  return error?.response?.data?.message || error?.message || fallback
}

export async function syncFeishuData(warehouseCode, feishuConfigId) {
  if (config.useMockData) {
    return getMockFeishuSyncResult(warehouseCode, feishuConfigId)
  }

  try {
    const response = await http.post('/sync/feishu', {
      warehouse_code: warehouseCode || null,
      feishu_config_id: feishuConfigId || null
    })

    if (!response.data?.success) {
      throw new Error(response.data?.message || '飞书同步失败')
    }

    return {
      success: true,
      data: response.data.data?.items || [],
      summary: response.data.data?.summary || {
        totalPlanVolume: 0,
        totalActualVolume: 0,
        totalOverReceive: 0,
        productCount: 0
      },
      meta: response.data.meta || {},
      syncTime: response.data.syncTime || new Date().toLocaleString('zh-CN')
    }
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockFeishuSyncResult(warehouseCode, feishuConfigId)
    }

    return {
      success: false,
      error: normalizeError(error, '飞书同步失败'),
      syncTime: new Date().toLocaleString('zh-CN')
    }
  }
}
