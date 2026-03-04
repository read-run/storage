import http from './http.js'
import config from '../config/index.js'
import { getMockSyncConfigs } from '../mock/viewerData.js'

function normalizeError(error, fallback) {
  const status = error?.response?.status
  const serverMessage = error?.response?.data?.message
  if (status === 503 && serverMessage) {
    return serverMessage
  }

  const rawMessage = serverMessage || error?.message || ''
  if (
    /SQLSTATE|HY000|\b2002\b|ECONNREFUSED|Connection refused|php_network_getaddresses|cannot connect|无法连接/i.test(rawMessage)
  ) {
    return '数据库服务不可用，请检查后端和 MySQL 是否已启动。'
  }

  return rawMessage || fallback
}

function assertWritableMode() {
  if (config.viewOnlyMode || config.useMockData) {
    throw new Error('查看版不支持修改同步配置')
  }
}

export async function getSyncConfigs() {
  if (config.useMockData) {
    return getMockSyncConfigs()
  }

  try {
    const response = await http.get('/sync-configs')
    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载同步配置失败')
    }
    return response.data.data || {}
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockSyncConfigs()
    }
    throw new Error(normalizeError(error, '加载同步配置失败'))
  }
}

export async function createFeishuConfig(payload) {
  assertWritableMode()
  try {
    const response = await http.post('/sync-configs/feishu', payload)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '创建飞书配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '创建飞书配置失败'))
  }
}

export async function updateFeishuConfig(id, payload) {
  assertWritableMode()
  try {
    const response = await http.put(`/sync-configs/feishu/${id}`, payload)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '更新飞书配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '更新飞书配置失败'))
  }
}

export async function deleteFeishuConfig(id) {
  assertWritableMode()
  try {
    const response = await http.delete(`/sync-configs/feishu/${id}`)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '删除飞书配置失败')
    }
    return true
  } catch (error) {
    throw new Error(normalizeError(error, '删除飞书配置失败'))
  }
}

export async function activateFeishuConfig(id, warehouseCode) {
  assertWritableMode()
  try {
    const response = await http.post(`/sync-configs/feishu/${id}/activate`, {
      warehouse_code: warehouseCode || null
    })
    if (!response.data?.success) {
      throw new Error(response.data?.message || '启用飞书配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '启用飞书配置失败'))
  }
}

export async function createWmsConfig(payload) {
  assertWritableMode()
  try {
    const response = await http.post('/sync-configs/wms', payload)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '创建 WMS 配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '创建 WMS 配置失败'))
  }
}

export async function updateWmsConfig(id, payload) {
  assertWritableMode()
  try {
    const response = await http.put(`/sync-configs/wms/${id}`, payload)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '更新 WMS 配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '更新 WMS 配置失败'))
  }
}

export async function deleteWmsConfig(id) {
  assertWritableMode()
  try {
    const response = await http.delete(`/sync-configs/wms/${id}`)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '删除 WMS 配置失败')
    }
    return true
  } catch (error) {
    throw new Error(normalizeError(error, '删除 WMS 配置失败'))
  }
}

export async function activateWmsConfig(id, warehouseCode) {
  assertWritableMode()
  try {
    const response = await http.post(`/sync-configs/wms/${id}/activate`, {
      warehouse_code: warehouseCode || null
    })
    if (!response.data?.success) {
      throw new Error(response.data?.message || '启用 WMS 配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '启用 WMS 配置失败'))
  }
}
